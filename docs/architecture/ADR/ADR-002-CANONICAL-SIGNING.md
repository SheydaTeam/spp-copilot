# ADR-002: Canonical Package Signing

- **Status:** Accepted
- **Decision:** Approved by maintainer on 2026-12-04
- **Date:** 2026-12-04
- **Scope:** SPB 1.0 section digests, canonical signing input, and `SIGN`
  envelope; key trust and provider selection are specified by ADR-003/004

## Context

SPB authenticity and integrity require a signing input that has exactly one
byte representation across build and runtime implementations. ADR-001 fixes
the 64-byte header, 32-byte directory entries, big-endian integers, ordering,
and absence of compression. ADR-001 is accepted for the outer-container
layout. The revised `META` payload schema is proposed in ADR-014 and remains
an independent approval dependency.

The Phase 3 requirements select SHA-256 section digests and Ed25519
signatures. The canonical manifest must bind package metadata and every
included section, including unknown optional sections. It excludes only the
signature bytes themselves to avoid self-reference.

## Decision

Use a domain-separated binary manifest and a detached Ed25519 signature. Do
not sign JSON, a textual representation, or the complete raw package.

### Section digests and signed section set

- Calculate SHA-256 over the exact stored bytes of every section other than
  `SIGN`. Compression is disabled, so stored and logical section bytes are
  identical.
- Include all sections, including unknown optional sections, in canonical
  directory order.
- Do not store section digests in directory entries; the signer and verifier
  independently calculate them while constructing/verifying the manifest.
- Include the exact `SIGN` directory entry and the first 18 bytes of its
  payload (the algorithm ID and key ID) in the manifest. Exclude only the
  final 64-byte signature and do not calculate a digest for `SIGN`.
- ADR-001 requires `SIGN` to be mandatory and last, with the package size
  matching the input length. Its fixed envelope length is defined below.

### Exact signature input

The signature input is the following concatenation, with no padding or
additional bytes:

1. The ASCII bytes `SPBPKG01-MANIFEST-V1` followed by one NUL byte (`00`).
2. The exact 64-byte serialized SPB header.
3. `u32be(N)`, where `N` is the total number of directory entries, including
   `SIGN`.
4. For each directory entry in directory order:
   - the exact serialized 32-byte directory entry; then
   - if the entry is not `SIGN`, the 32-byte SHA-256 digest of that section's
     stored bytes; or
   - if the entry is `SIGN`, the first 18 bytes of its payload.

The fixed-width header and entries use ADR-001's big-endian representation.
The transcript therefore binds the format version, package flags and size,
section ordering, every included section's type, flags, offset, exact length,
reserved bytes, and content digest. The `META` section digest binds its exact
metadata bytes. Unknown optional section entries and content are also bound.
The `SIGN` entry binds the envelope length and directory metadata, while its
18-byte prefix binds the algorithm and key selector. Padding is not copied
into the transcript; ADR-001 requires it to be zero and the section offsets
are signed.

The `SIGN` section's key ID is a selector for the runtime trust store, not a
trust anchor. Under ADR-004, key IDs are derived from unique public keys; a
changed selector changes the signed input and invalidates the signature. SPB
1.0 supports only the Ed25519 algorithm ID below; every other ID is rejected
before verification.

With 32 sections (31 non-`SIGN` sections), the maximum transcript is 2,123
bytes: 21-byte domain separator, 64-byte header, 4-byte count, 32 directory
entries of 32 bytes each, 31 digests of 32 bytes each, and the 18-byte `SIGN`
prefix.

### `SIGN` envelope

The `SIGN` payload has exactly 82 bytes:

| Offset | Width | Field | SPB 1.0 value |
|---:|---:|---|---|
| 0 | 2 bytes | Algorithm ID, unsigned big-endian | `0x0001` = Ed25519 detached signature |
| 2 | 16 bytes | Key ID | ADR-004 derived key identifier |
| 18 | 64 bytes | Signature | Ed25519 detached signature over the input above |

No other algorithms or envelope lengths are valid in SPB 1.0. The section
directory marks `SIGN` mandatory. The signature bytes are the only `SIGN`
payload bytes omitted from the manifest.

SPB 1.0 has no independent `SIGN` envelope-version field. The signed outer
SPB format version and the exact 82-byte envelope length define its
interpretation. Any future incompatible `SIGN` envelope change requires an
explicit SPB format-versioning or compatibility decision before use; it must
not be introduced as an undocumented extension. Any new envelope metadata
must be included in the signed transcript, with only the final 64-byte
signature excluded.

### Signing and verification workflow

1. Build all non-`SIGN` sections and finalize their directory entries.
2. Select the key ID, construct the 18-byte `SIGN` prefix, and finalize the
   `SIGN` directory entry, header, and package size. The signature field is
   reserved as 64 bytes.
3. Calculate each non-`SIGN` section digest and construct the exact manifest.
4. Sign the manifest with the release Ed25519 private key and place the
   64-byte result after the `SIGN` prefix.
5. Re-open the completed artifact and validate its structure, digests, and
   signature through the package-reader path before publication.

Private keys remain in controlled release/build infrastructure. They must not
be committed, placed in customer packages, logged, or exposed as CLI
arguments/process-list values. The runtime fails closed on malformed
envelopes, unsupported algorithm IDs, unknown key IDs, invalid signatures,
or any manifest mismatch.

## Alternatives considered

### Exclude the complete `SIGN` entry and payload

Would leave the algorithm and key selector outside the signed transcript.
Rejected because the entry and envelope prefix can be included without
self-reference; only the fixed-size signature bytes need exclusion.

### Sign the complete raw package except the signature bytes

Would make zero-padding bytes part of the signing contract and duplicate
directory parsing rules. Rejected in favor of the explicit manifest.

### Canonical JSON manifest

Would require a separate canonical JSON rule for key order, duplicate keys,
number representation, and string escaping. Rejected in favor of the
fixed-width binary contract.

### Put digests in directory entries

Would change ADR-001's accepted 32-byte directory layout and create a
signature/directory dependency. Rejected; digests are computed into the
canonical signing input.

## Consequences

- Build and runtime use the same byte-exact transcript regardless of host
  JSON or locale behavior.
- Any modification to a section, its directory metadata, or the `SIGN`
  algorithm/key selector changes the signed input and invalidates the
  package signature.
- The signature binds section offsets and lengths but does not authenticate
  zero padding bytes directly; the parser must reject non-zero padding.
- ADR-014 defines the proposed revised `META` encoding; this ADR authenticates
  its exact bytes but does not approve that schema.

## Security implications

Ed25519 authenticates the manifest only when verification uses a trusted
public key. A valid signature does not grant authorization or licensing and
does not make the bytecode a sandbox. The verifier must validate package
bounds before hashing section contents and must never execute partially
verified data.

## Tests required

- Byte-exact golden manifest and `SIGN` envelope fixtures.
- RFC 8032 Ed25519 known-answer vectors.
- Known-answer vectors generated by independent standard Ed25519
  implementations; these are test fixtures, not alternative Runtime
  providers.
- Tampering of header, every directory entry including `SIGN`, each signed
  directory field, metadata, known/unknown optional section bytes, section
  ordering, and the `SIGN` algorithm/key ID.
- Reject malformed package structure and every non-zero padding byte before
  any bytecode execution.
- Wrong/unknown key ID, unsupported algorithm ID, malformed envelope size,
  truncated signature, and invalid signature.
- Deterministic output when all build inputs, including package metadata and
  package identifier, are fixed.
- PHP 8.0-8.5 verification tests.

## Dependencies not waived by this approval

1. ADR-003 remains Proposed. It selects native PHP Sodium as the sole
   verification backend, pending the Native Sodium compatibility and strict
   public-key validation evidence and explicit approval.
2. ADR-004 must approve the 16-byte key ID derivation and prove that IDs map
   uniquely to runtime trust entries.
3. ADR-014 remains a separate approval dependency. Acceptance of this
   signing transcript does not approve the revised metadata schema or
   authorize implementation.

## Approval gate

This ADR is Accepted. Its approval does not authorize implementation.
Phase 3 signing or package code must not begin until ADR-003 and ADR-004 and
all dependent format decisions are approved and implementation is explicitly
authorized. The parser must validate the complete package structure,
including all zero-padding constraints, before any bytecode execution.
