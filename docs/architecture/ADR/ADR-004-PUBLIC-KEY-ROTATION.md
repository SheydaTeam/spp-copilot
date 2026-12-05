# ADR-004: Public-Key Distribution and Rotation

- **Status:** Proposed
- **Decision:** Proposed; Native PHP Sodium is the only permitted verification
  backend, with provider and Release Engineering evidence still outstanding
- **Date:** 2026-12-04
- **Scope:** Runtime trust ring, package key identifiers, key rotation,
  compromise response, and offline rollback limitations

## Context

SPB verification requires an Ed25519 public key trusted by the installed
Runtime. Private signing keys must remain outside Runtime distributions,
packages, and trust rings. Customers may be offline, so the Runtime cannot
depend on online key discovery or revocation.

The supported PHP range is 8.0–8.5 on 64-bit PHP only.
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. This
applies to the custom cryptographic component wherever it executes and to
every future customer Runtime that includes it. It does not change this ADR's
key-ID, trust-ring, validation, or rotation requirements.

ADR-002 defines a 16-byte key ID in the final `SIGN` envelope. This ADR
defines how that ID maps to an embedded key record and how product releases
introduce, overlap, retire, or urgently remove keys.

Current evidence update (2026-12-05): the isolated custom validator passed
its PHP 8.0–8.5 CLI compatibility matrix in Actions run `47519589856`, and
the Native Sodium API suite passed its corresponding matrix in run
`47519589850`, both at commit
`66bf7e710bde4b38343425170e6c4425cd767e73`. Neither run executes a Runtime
trust-ring parser or proves the complete ring admission and rotation path.
The custom validator has not received an independent security review.

All Ed25519 detached signatures in this ADR—including SPB package
signatures, Runtime release manifests, release-key transitions, recovery
authorization, and offline updates—must be verified using the native PHP
`sodium_crypto_sign_verify_detached($signature, $message, $publicKey)` API
after the ADR-003 Native Sodium preflight. No fallback provider is permitted.

## Proposed decision

Ship a versioned public-key ring as part of each trusted Runtime bundle.
Runtime verification never fetches trust material, accepts a key supplied by
an SPB, or performs online revocation checks. Only the Runtime distribution
can change the trust ring.

### Key ID derivation and encoding

Each Ed25519 public key is exactly 32 raw bytes. Derive its 16-byte key ID as:

```text
digest = SHA-256(
    ASCII("SPB-KEY-ID-V1") || 0x00 || raw_ed25519_public_key
)
key_id = digest[0:16]
```

The digest is the standard 32-byte SHA-256 output; the key ID is its first 16
bytes without truncation encoding or byte reversal. Key IDs and public keys
are stored as raw bytes in the trust ring and `SIGN` payload. Human-readable
representations use lowercase hexadecimal. Comparisons use exact fixed-length
byte strings; key-ID lookup must not normalize, trim, case-fold, or decode a
package-provided textual form.

Ring generation recomputes every ID from its public key. The Runtime rejects
a record whose ID does not match that derivation, whose public key is not
exactly 32 bytes, or whose ID or public key duplicates another record. An
ID is never reassigned to a different public key.

### Strict Ed25519 public-key validation

Before accepting a ring record, the Runtime validates the raw public key
without normalizing or repairing it:

The future Runtime must first verify `PHP_INT_SIZE === 8` in the actual
execution SAPI before loading the protected artifact, validating the trust
ring or this key, verifying a detached signature, or executing protected
bytecode. A CLI-only architecture check is insufficient.

- The key is exactly 32 bytes.
- Its compressed Edwards-point encoding is canonical: the encoded `y`
  coordinate is less than `p = 2^255 - 19`, decoding succeeds, and
  re-encoding the decoded point produces the identical 32 bytes.
- The point is not the identity and is in the prime-order subgroup:
  `[L]A = identity`, where
  `L = 2^252 + 27742317777372353535851937790883648493`.
- Consequently, non-identity small-order points and points outside the
  prime-order subgroup are rejected.
- Invalid, non-canonical, small-order, or non-subgroup encodings are rejected;
  they are not reduced, normalized, or accepted as aliases for another key.

Signature verification success alone does not establish that a trust-ring key
meets these conditions. Before admitting or using a key, the Runtime must
validate it through the native PHP
`sodium_crypto_sign_ed25519_pk_to_curve25519($publicKey)` API and discard the
conversion output. This candidate validation gate requires linked libsodium
1.0.18 or later. Version 1.0.16 is insufficient because its subgroup
predicate only checked whether the multiplied point's X coordinate was zero,
which does not distinguish the identity from an order-2 point. Version 1.0.18
checks both X=0 and Y=Z for the identity.
Official 1.0.20-FINAL, 1.0.21-FINAL, and 1.0.22 tags retain the same `[L]P`
helper shape. They do not contain the later Divide-and-Pair implementation
present on libsodium master. This evidence does not justify a 1.0.21 minimum
or establish complete prime-order subgroup validation in 1.0.21/1.0.22.
The conversion function itself does not call an explicit canonical-encoding
predicate; all non-canonical encodings, including the complete y=p..p+18
range and sign-bit variants, must therefore be rejected by the exact Native
PHP path on every supported version. Invalid input throws `SodiumException`
through PHP's native extension wrapper and must cause fail-closed rejection.
This API is used as the key-validation gate only;
`sodium_crypto_sign_verify_detached()` remains the only signature verification
function.

ADR-003 records the exact PHP wrapper and libsodium source paths and the
available local vector evidence. The complete validation contract must still
be exercised through the actual native PHP API on every PHP 8.0-8.5 Runtime
target before ADR-004 acceptance. No custom point decoder or cryptographic
validator, WordPress compatibility function, OpenSSL, FFI, or alternate
provider may be introduced. If the Native Sodium API fails any required
vector on a supported environment, stop and request an explicit architectural
decision; do not weaken these requirements.

### Signing-key generation and custody

SPB package-signing keys are generated separately for production and
non-production environments using controlled key generation and a
cryptographically secure random source. Validate its public key under the
strict rules above through the Native Sodium path before assigning its key ID.
A package-signing key is never
reused as a Runtime-release or recovery key.

The same custody controls apply to Runtime-release signing keys, with
separate HSM partitions and operator scopes. The recovery private key is
maintained offline and separately from routine signing keys.

Production private keys are non-exportable in an HSM or equivalent managed
signing service. Only named release operators may request signing; access
requires strong authentication and two-person approval. CI may submit a
release artifact digest for signing but cannot read or export private-key
material. Audit records include the key ID, artifact digest, release
identifier, requester, approver, and time, but never private-key bytes.

Maintain encrypted HSM-native backup material under offline custody. Access
to restore it requires two of three designated custodians. Never store or
transport plaintext private-key backups. Test restoration in a separate
controlled HSM at least annually and record the result. If the key cannot be
backed up under these controls, document that constraint and use a planned
replacement-key rotation rather than exporting the key.

### Versioned trust-ring encoding

The ring is an exact binary encoding embedded in the trusted Runtime bundle.
All integer fields are unsigned big-endian. No padding, optional fields, or
trailing bytes are allowed.

#### Header (20 bytes)

| Offset | Width | Field | SPB 1.0 trust-ring value |
|---:|---:|---|---|
| 0 | 8 bytes | Magic | ASCII `SPBKRNG1` |
| 8 | 2 bytes | Format major | `1` |
| 10 | 2 bytes | Format minor | `0` |
| 12 | 2 bytes | Record size | `52` |
| 14 | 2 bytes | Flags/reserved | `0` |
| 16 | 4 bytes | Record count | `1` through `32` |

#### Key record (52 bytes)

| Record offset | Width | Field | Encoding |
|---:|---:|---|---|
| 0 | 2 bytes | Algorithm ID | `0x0001` = Ed25519 |
| 2 | 2 bytes | Key status | `0x0001` = active; `0x0002` = verify-only |
| 4 | 16 bytes | Key ID | Raw derived key ID |
| 20 | 32 bytes | Public key | Raw Ed25519 public key |

The complete ring length is exactly `20 + record_count * 52` bytes. The
Runtime rejects a bad magic, unsupported version, non-zero flags, record-size
mismatch, zero or excessive record count, truncated or trailing bytes,
unsupported algorithm/status, invalid public key or derived ID, duplicate
ID/key, and a ring that does not contain exactly one active record.

Records must be sorted by their raw 16-byte key IDs in ascending
lexicographic byte order. Ring generation sorts records before serialization;
the Runtime rejects an out-of-order ring rather than sorting or normalizing it.

Both `active` and `verify-only` records are trusted for package verification.
The single `active` record identifies the only key authorized by the release
process for signing new packages. `verify-only` keys remain trusted for
existing packages but must not be used to sign new releases. These statuses
are ring policy, not package-supplied values. A removed or compromised key is
absent from the ring; there is no `revoked` status that an old Runtime could
interpret differently.

Private keys are never included in the Runtime, any SPB package, or the
distributed ring. Unknown algorithms, IDs not present in the ring, or
malformed records cause verification to fail closed. No record can be added
or overridden by package data.

### Runtime distribution and normal rotation

An updated trust ring is delivered only inside a versioned Runtime bundle
published through the product's normal authenticated release channel. For
offline customers, the product publishes an equivalent signed offline
Runtime bundle. The ring is not independently downloaded, changed by an SPB,
or fetched by the Runtime.

#### Runtime release authenticity and customer verification

Runtime-release signing keys are separate from SPB package-signing keys. Each
Runtime bundle is accompanied by a fixed-format release manifest and a
detached Ed25519 signature. The manifest contains:

| Field | Width | Encoding |
|---|---:|---|
| Runtime version | 6 bytes | Three `u16be` components: major, minor, patch |
| Bundle length | 8 bytes | `u64be`, exact byte length |
| Bundle SHA-256 | 32 bytes | SHA-256 of the exact Runtime bundle bytes |
| Trust-ring SHA-256 | 32 bytes | SHA-256 of the exact embedded package trust-ring bytes |
| Release key ID | 16 bytes | First 16 bytes of `SHA-256(ASCII("SPP-RUNTIME-RELEASE-KEY-ID-V1") || 0x00 || raw_ed25519_public_key)` |

The signature input is the exact 94-byte manifest preceded by
`ASCII("SPP-RUNTIME-RELEASE-V1") || 0x00`. The detached signature is exactly
64 bytes. The release key ID is included in the signed manifest and must
resolve to a release-verification key already trusted by the installed
Runtime. Verification uses the native PHP Sodium API required by ADR-003;
there is no alternate implementation. The package trust ring in this ADR is
not the release-verification key store.

The initial Runtime installation must arrive in a product-publisher-signed
installer or equivalent authenticated release artifact. Its release
verification key is pinned in the installed update verifier, and the
publisher's key fingerprint and verification procedure are published through
an independently authenticated product channel. The updater verifies the
manifest signature, exact bundle length, bundle digest, and trust-ring digest
before installation or trust-ring replacement. HTTPS protects transport but
is not a substitute for these checks.

Customers verify the initial installer using the publisher's documented
verification utility and compare its publisher key fingerprint with the
independently published product fingerprint. That utility and its execution
environment must also require native PHP Sodium and use the same direct
native verification API; it must not bundle an alternate provider. For
subsequent updates, the installed Runtime verifies the release manifest and
artifact before installation. A release-key transition
is carried in the new Runtime bundle; that bundle's manifest must verify
under a currently trusted release key before the new key is installed. The
pre-pinned recovery key remains trusted and cannot be removed by a normal
release-key transition.

Online and offline Runtime updates use the same manifest and signature.
Offline bundles include the Runtime bytes, manifest, and detached signature;
the customer verifies them with the verifier in the already trusted Runtime
or the product's documented standalone verification utility before
installation. The verifier's PHP environment must have native Sodium and
libsodium >=1.0.18; no network access is required. Release-key transitions must be
authorized by a manifest signed under a currently trusted release key and
must preserve an offline recovery verification key pinned by the initial
authenticated Runtime. If the release-signing key is suspected compromised,
the recovery key authorizes the emergency update; it is not used for routine
releases. The product must publish the exact fingerprint and verification
instructions for both online and offline customers.

Normal rotation follows this release sequence:

1. Generate a new Ed25519 key in controlled release infrastructure. Keep its
   private key out of source control, Runtime and package artifacts, logs,
   and command-line arguments. Compute its ID using the formula above.
2. Publish Runtime release **R1** with the previous key still `active` and
   the new key marked `verify-only`. Continue signing packages with the
   previous key. R1 preloads trust for the new key without breaking customers
   whose Runtime has not yet been updated.
3. Make R1 available through every supported distribution path, including an
   authenticated offline Runtime bundle. Announce the planned signing
   cutover, the minimum Runtime version that will accept new-key packages,
   and the update deadline/support consequences.
4. Do not cut over while pre-R1 Runtime installations remain in the supported
   customer cohort. If necessary, extend the R1 phase and continue using the
   old key as `active`; the new key remains `verify-only`.
5. Once release engineering has ended support for pre-R1 Runtime installations
   and the update path/deadline have been communicated, publish **R2** with
   the new key marked `active` and the previous key marked `verify-only`.
   Switch new package signing to the new key at this cutover. Both R1 and R2
   trust both keys; R1 and later can verify new-key packages.
6. Remove the old key no earlier than a later Runtime release after R2 and
   after the published support window for old-key packages has ended. Extend
   the overlap if product support commitments require it. From the first
   Runtime release without that key onward, old-key packages are rejected.

The overlap is release-based, not clock-enforced: old-key packages remain
verifiable while the installed Runtime includes the old key. An offline
customer does not receive a trust-ring change until installing a Runtime
update.

### Compatibility policy for customers who have not updated

A Runtime older than R1 trusts the old key only. It accepts old-key packages
but rejects packages signed by the new key. R1 trusts both keys, initially
with the old key active. R2 and later trust both keys during the overlap, with
the new key active. After the old key is eventually removed, updated Runtimes
reject old-key packages.

At the R2 signing cutover, new packages require R1 or later. A customer who
has not installed R1 cannot verify those packages and must update the Runtime
before installing them. There is no package-supplied key, online exception,
or dual-signature fallback in SPB 1.0. Release engineering must not start the
cutover until pre-R1 installations are outside the supported cohort or have
received a documented update path and deadline. Customers unable to update
may continue using packages they already trust, but will not receive new
packages after the cutover. The same compatibility break may be necessary
sooner during an emergency compromise response.

### Compromised-key response

If a signing key is suspected compromised:

1. Stop using it to sign packages immediately and restrict access to the
   affected signing infrastructure.
2. Generate a replacement key and compute its ID.
3. Publish an emergency Runtime bundle whose ring omits the compromised key
   and contains the replacement as the single active key. Do not retain the
   compromised key as verify-only.
4. Sign the emergency Runtime bundle with the separate Runtime-release key
   and distribute it through the normal authenticated channel and as an
   offline update for offline customers. If that release key is also
   compromised, authorize the update with the pre-pinned offline recovery
   key. Rebuild and re-sign packages that must remain supported.
5. Document which Runtime releases remove trust in the compromised key and
   which old packages now fail verification.

This only protects installations running a Runtime with the updated ring.
Older Runtime copies may continue trusting the compromised key until they
are updated. There is no immediate, universal, or remote revocation in this
offline architecture.

### Unknown keys and compatibility behavior

If a package references a key ID absent from the installed ring, verification
fails closed before any package content is executed. The Runtime does not
fetch a key, trust a package-supplied key, or silently fall back to another
algorithm. The product reports that the package key is unknown and requires
either an updated Runtime with the intended trusted key or a package
re-signed with a key already trusted by that Runtime.

### Rollback, downgrade, and revocation limits

An operator may restore an older Runtime bundle if the product's deployment
process permits it. The trust ring rolls back with that Runtime. SPP does not
cryptographically prevent restoring an older ring; a rollback may re-trust a
key that a newer Runtime removed, including a compromised key.

There is no online revocation, real-time key-status check, or guaranteed
rollback protection. Package timestamps or customer wall-clock time do not
provide an anti-rollback guarantee. Customers who do not install Runtime
updates retain the older ring's trust decisions and remain exposed to keys
that only a newer ring removes. Product release guidance must make this
upgrade responsibility and limitation explicit.

## Alternatives considered

### Runtime network key discovery or revocation

Would add network availability, server trust, caching, and online
time-of-check behavior to verification and would not protect offline
customers. Rejected.

### Public key supplied by the package

Would allow an attacker to replace both the package and its asserted trust
key. Rejected.

### Host/operator-supplied trust ring

Would move product trust configuration to each customer host and conflict
with the selected product-managed Runtime release policy. Rejected.

### Time-based key expiration

Would make package acceptance depend on customer wall-clock correctness and
would not provide reliable revocation for offline deployments. Rejected.

## Consequences

- Trust changes only when a customer installs an authenticated Runtime
  release or offline Runtime bundle.
- The minimum normal overlap includes two successive stable Runtime releases;
  packages signed by the old key remain verifiable while their installed
  Runtime contains that key.
- Removing a key invalidates its packages on updated Runtimes, even if an
  older Runtime accepted them.
- Rolling back a Runtime can restore old trust. There is no cryptographic
  anti-rollback protection or online revocation.
- Emergency removal cannot protect old or offline Runtime installations
  until they receive and install an updated bundle.
- Encryption remains disabled for MVP; this trust ring is only for signature
  verification.

## Security implications

The package cannot choose a trust anchor. The ring validates identifiers
against exact raw public keys and rejects malformed, duplicate, ambiguous, or
unsupported records. The authenticated Runtime distribution remains part of
the trust boundary. Signatures provide package authenticity and integrity,
not licensing, authorization, sandboxing, or rollback protection.

## Tests required

The isolated ADR contract checks in
`tests/phase3/KeyRotationSpecificationTest.php` execute the two supplied
RFC 8032 key-ID vectors, raw-byte ordering rule, and complete R1/R2
compatibility matrix. Run them with
`vendor/bin/phpunit --configuration tests/phase3/phpunit.xml`. They are
specification checks only: they do not call a selected Ed25519 provider or a
Runtime trust-ring implementation, and do not close the provider-validation
or Runtime conformance test gates below.

- Key-ID known-answer vectors for the exact domain separator, NUL byte,
  public-key bytes, SHA-256 digest, and 16-byte truncation.
- Use these RFC 8032 public-key vectors and the key IDs derived by the formula
  above (RFC 8032 §7.1):

  | Fixture | Public key (raw 32-byte hex) | Expected key ID |
  |---|---|---|
  | RFC 8032 test vector 1; valid | `d75a980182b10ab7d54bfed3c964073a0ee172f3daa62325af021a68f707511a` | `ba97633112056b10006592a69abca9f0` |
  | RFC 8032 test vector 2; valid | `3d4017c3e843895a92b70aa74d1b7ebc9c982ccf2ec4968cc0cd55f12af4660c` | `0b51b20df60fe775ba9a0cf71da89310` |

- Record-order vector: the vector 2 record (`0b51...9310`) precedes the
  vector 1 record (`ba97...a9f0`) and is accepted; the reversed order is
  rejected. Both IDs must first validate against their public keys.
- Public-key validation negative vectors (all 32 bytes, little-endian point
  encoding):

  | Case | Encoding | Expected result |
  |---|---|---|
  | Identity/small-order point | `0100000000000000000000000000000000000000000000000000000000000000` | Reject |
  | Order-2 point | `ecffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff7f` | Reject |
  | Non-canonical `y = p` | `edffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff7f` | Reject |
  | Canonical point outside the prime-order subgroup (`y = 3`) | `0300000000000000000000000000000000000000000000000000000000000000` | Reject |

- Exact ring encoding/decoding vectors, version/length/count checks, and
  rejection of malformed headers, records, trailing bytes, unsupported
  algorithms/statuses, invalid public-key lengths, ID mismatch, duplicate
  IDs, duplicate public keys, and out-of-order records. Include vectors
  proving ascending raw-key-ID ordering is accepted and unsorted order rejected.
- Ed25519 public-key validation vectors for canonical valid keys, non-canonical
  point encodings, invalid points, identity/small-order points, and points
  outside the prime-order subgroup. Run them through the exact native PHP
  `sodium_crypto_sign_ed25519_pk_to_curve25519()` path on PHP 8.0-8.5 and
  ensure invalid ring records fail closed. Do not infer this property from a
  successful detached signature verification.
- Valid packages with active and verify-only keys; unknown IDs fail closed.
- Normal rotation: R1 retains old as active and preloads new as verify-only;
  R2 makes new active and old verify-only; both releases trust both keys.
- Old Runtime behavior:

  | Installed Runtime ring | Old-key package | New-key package |
  |---|---|---|
  | Pre-R1; old key only | Accept | Reject |
  | R1; old active, new verify-only | Accept | Accept |
  | R2; new active, old verify-only | Accept | Accept |
  | After old-key removal; new key only | Reject | Accept |

  Verify that the release cutoff requires R1 or later for new-key packages.
- Removal after the support window: an updated Runtime without the old key
  rejects its packages while new-key packages remain valid.
- Compromise removal: the replacement key works, the compromised key is
  rejected by the emergency Runtime, and an older Runtime fixture still
  accepts the compromised key to demonstrate the offline limitation.
- Rollback fixture: restoring an older Runtime restores its earlier trust
  ring; tests must not imply cryptographic anti-rollback enforcement.
- No SPB package can introduce, replace, or override a trust-ring record.
- Runtime release-manifest vectors for exact 94-byte serialization, domain
  separation, signature verification, bundle length/hash and trust-ring hash
  mismatches, unknown release keys, and tampered signatures.
- Runtime update-authentication tests proving that online and offline
  delivery use identical signed artifacts; an update with an invalid
  signature or mismatched hash must not install or replace trust material.
- Release-key transition and offline-recovery tests: a transition signed by
  a currently trusted release key is accepted, an untrusted replacement
  key is rejected, and an emergency recovery-key signature works without
  network access.
- Key-custody process tests/audit evidence for dual approval, HSM access,
  encrypted backup restoration under two-person control, and separation of
  package, Runtime-release, and recovery keys.

## Open dependencies before acceptance

1. ADR-003 must be explicitly approved after the Native Sodium PHP 8.0-8.5
   matrix and strict public-key vector evidence are complete. Native Sodium is
   mandatory and there is no native/fallback equivalence test.
2. Release Engineering must review and ratify
   `docs/RELEASE-ENGINEERING-KEYS-AND-RUNTIME-UPDATES.md`, fill its
   product-specific release-plan values, and provide evidence for authenticated
   Runtime distribution, offline verification/installation, key custody and
   recovery, R1/R2 coordination, customer communications, and the support
   window used to determine when the old key may be removed.
3. The provider-independent contract checks are present, but implementation-
   facing tests must exercise Native Sodium valid and malformed public-key
   handling, canonical ring parser/order enforcement, and actual Runtime
   compatibility behavior once those components are separately authorized.
   The tests must not be used to weaken the validation rules.

The custom public-key validator source is isolated and not integrated. Its
deterministic-key `[L]P` failure was traced to fixed-width field subtraction
underflow and corrected; local PHP 8.0-8.5 CLI suites and independent
affine-oracle comparisons pass. Current custom-validator run `47519589856`
passed all six 64-bit matrix jobs at the recorded commit. The 64-bit
architecture policy is approved; independent cryptographic review and
Runtime/trust-ring evidence remain open. It must not be used as a trust-ring
gate until those gates and separate implementation authorization are
complete. This implementation status does not alter the strict ADR-004
contract or authorize Phase 3.

## Approval gate

This ADR remains Proposed until the trust-ring encoding, rotation schedule,
emergency process, and rollback limitations are explicitly accepted.
Package verification or signing code must not begin until ADR-001 through
ADR-004 and ADR-014 are approved and implementation is explicitly authorized.
