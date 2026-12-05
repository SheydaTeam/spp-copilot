# Release Engineering: Signing-Key Custody and Runtime Updates

- **Status:** `MAINTAINER_RATIFIED_EXTERNAL_VERIFICATION_WAIVED`
- **Date:** 2026-12-05
- **Release Engineering owner:** SPP maintainer
- **Approval authority:** SPP maintainer
- **Applies to:** ADR-004 package-signing keys and authenticated Runtime releases
- **Approval effect:** The maintainer has ratified the documented policy and
  accepted the risk of proceeding without external operational verification.
  This does not claim that operational exercises have been executed or
  authorize Phase 3 implementation or release signing.

## Purpose and current limitations

This runbook records the ratified ADR-004 key custody, Runtime authenticity,
offline update, and rotation policy. Product-specific operational values are
maintained in the relevant restricted operational systems and are not
reproduced here. This repository does not establish that an HSM was
provisioned, custodians were named, channels were exercised, or a rotation
was completed. Operational evidence was unavailable or is not required for
this policy approval; external operational verification is waived.

The package trust ring is delivered only inside an authenticated Runtime
bundle. Package-signing, Runtime-release, and offline-recovery keys are
separate. Runtime updates use a signed manifest and require no network access
for cryptographic verification. Offline installations remain exposed to keys
removed only in Runtime versions they have not installed; rollback can restore
an older trust ring. There is no online revocation or cryptographic
anti-rollback guarantee. Encryption remains disabled.

Protected artifacts support PHP 8.0–8.5 on 64-bit PHP only.
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. This
policy applies to the actual PHP SAPI executing the protected product, not
only to the build host or CLI. The future Runtime must check architecture
before loading an SPB package, validating the trust ring or a custom
Ed25519 public key, verifying a detached signature, or executing bytecode.
The proposed failure diagnostic is
`SPP-RT-PLATFORM-64BIT-REQUIRED`; it has not been registered or implemented.

Every Ed25519 detached-signature verification performed by the Runtime, an
initial installer, or a standalone Runtime-update verification utility must
use PHP's native `sodium_crypto_sign_verify_detached($signature, $message,
$publicKey)` API after the ADR-003 preflight. The PHP `sodium` extension must
be loaded in the actual SAPI running that verifier. Native Sodium may be
compiled into PHP or loaded as a shared extension. WordPress's compatibility
layer, Composer packages, OpenSSL, and every other fallback are prohibited;
the verifier must fail closed if native preflight fails. Every trusted package, Runtime-release, and recovery public key must pass the
custom SPP validator, including its canonical encoding and exact subgroup
checks. No installer or recovery utility is exempt. Native Sodium is used
only for detached-signature verification.

## Roles and separation of duties

Release Engineering owns the release plan, artifact publication, customer
notices, and evidence retention. The security/key custodians operate key
ceremonies and HSM recovery. A release requester cannot approve their own
signing request. At least two authorized people approve production signing
and sensitive key-management operations. CI may prepare and submit an
artifact digest, but must never receive private-key material or unrestricted
signing authority.

Before production key creation, the release record must identify the
authorized operator and approver roles, the primary and recovery custodians,
the HSM/service boundary, the independent publication channels, and the
incident contact path. Store names and contact details in the controlled
operations system, not in this public repository.

## Package-signing key generation and custody

1. Generate each production Ed25519 key inside an approved HSM or equivalent
   managed signing service using its cryptographically secure key-generation
   facility. Do not generate production keys on developer workstations or in
   CI. Use distinct keys and access scopes for production and non-production.
2. Record the ceremony identifier, algorithm, HSM key handle, creation date,
   operators, approver, and intended use. Do not export the private key or put
   its bytes in source control, build artifacts, Runtime bundles, SPB
   packages, logs, tickets, or command-line arguments.
3. Export only the 32-byte public key. Validate its exact encoding using the
   ADR-003-approved verifier/validation path against every positive and
   negative ADR-004 public-key vector. Do not substitute an unreviewed local
   point decoder. Stop the ceremony if the selected path does not enforce the
   ADR-004 canonical-encoding and prime-order-subgroup rules.
4. Compute the key ID as the first 16 bytes of
   `SHA-256(ASCII("SPB-KEY-ID-V1") || 0x00 || raw_public_key)`. Recompute it
   independently during review. Reject duplicate key IDs or duplicate public
   keys in the proposed ring.
5. Restrict signing access to named release operators with strong
   authentication, least privilege, and two-person approval. CI submits the
   package digest and release metadata to the signing service; an authorized
   HSM operation signs only the approved digest. Audit the key ID, digest,
   package/release identifier, requester, approver, result, and time. Never
   audit private material.
6. Store backups only as encrypted HSM-native backup material under offline
   custody. Require two of three designated custodians to authorize restore.
   Plaintext key export or backup is prohibited. Test restoration at least
   annually in a separate controlled HSM, recording the test and confirming
   that the restored key produces the expected public key and key ID.
7. Keep Runtime-release and offline-recovery keys in separate HSM partitions
   or equivalent isolated scopes. The recovery private key is offline and is
   not used for routine signing. Never reuse any of these keys as an
   application/package key.

If the approved signing service cannot enforce the custody controls, stop
release signing and resolve the control gap; do not make an uncontrolled
software key copy as a workaround.

## Runtime release authentication

Every Runtime release, online or offline, contains the same exact Runtime
bundle, release manifest, and detached signature. The fixed manifest is 94
bytes and contains:

| Field | Width | Encoding |
|---|---:|---|
| Runtime version | 6 bytes | Three unsigned big-endian `u16` components: major, minor, patch |
| Bundle length | 8 bytes | Unsigned big-endian `u64`, exact byte length |
| Bundle SHA-256 | 32 bytes | SHA-256 of exact Runtime bundle bytes |
| Trust-ring SHA-256 | 32 bytes | SHA-256 of exact embedded package trust-ring bytes |
| Release key ID | 16 bytes | First 16 bytes of `SHA-256(ASCII("SPP-RUNTIME-RELEASE-KEY-ID-V1") || 0x00 || raw_public_key)` |

Sign `ASCII("SPP-RUNTIME-RELEASE-V1") || 0x00 || manifest` with the distinct
Runtime-release key. The detached Ed25519 signature is exactly 64 bytes.
Verify the release key ID against a key already trusted by the installed
Runtime, then verify the signature, exact bundle length, bundle digest, and
trust-ring digest. Do not install or activate a new trust ring until all
checks pass. The verifier performs the Native Sodium preflight in its actual
PHP SAPI before any signature check. HTTPS is transport protection, not a
substitute for signature and digest verification.

### Initial installation

The initial installer or Runtime bundle must be authenticated by the product
publisher. The installed update verifier pins the initial release-verification
key. Release Engineering must publish the key fingerprint and verification
instructions through an independently authenticated product channel. The
release record must name both the initial distribution channel and the
independent fingerprint channel, and explain how customers compare them.
Transporting the installer and its only fingerprint through the same
unauthenticated channel is not sufficient. Any PHP-based installer or
standalone verifier used for initial installation must require Native Sodium
in the PHP SAPI that performs verification, run the ADR-003 preflight, and
use the direct native PHP verification API. A successful CLI check does not
prove that a web or installer SAPI has the extension enabled or is 64-bit.
Deployment verification must check the actual web/installer SAPI's PHP
version, `PHP_INT_SIZE`, and Native Sodium extension status, including native
availability and origin of `sodium_crypto_sign_verify_detached`. Ask the hosting provider to
verify the PHP-FPM pool or Apache module that serves the site; a separate CLI
binary does not establish the website's configuration. Do not publish `phpinfo()`
output; use a restricted temporary diagnostic or provider-side check and
remove it afterward. The
installation instructions must provide a check in the actual verifier
environment and must stop with an actionable error if the extension is
unavailable; they must not invoke a WordPress compatibility layer or another
cryptographic implementation.

Customers must ask providers to confirm support for 64-bit PHP 8.0–8.5 and
Native Sodium in the relevant web SAPI. Do not claim that every shared-hosting
provider supports all required versions or configurations.

### Online and offline updates

The online updater and offline procedure use byte-identical signed release
artifacts and the same verification rules. The offline package contains the
Runtime bundle, manifest, and detached signature. Before installation, a
customer verifies it with the verifier in the already trusted Runtime or the
product's documented standalone verification utility. The verification
instructions must specify how to obtain and authenticate the utility and
release-key fingerprint without relying on the update bundle being verified.
No network connection is needed to verify or install the offline artifact.

Installation is atomic with respect to trust: failed or incomplete
verification must leave the currently installed Runtime and trust ring
unchanged. Retain the prior bundle according to the product's deployment
policy, while clearly warning operators that restoring it also restores its
older trust decisions and does not provide rollback protection.

Release-key transitions must be authorized by a manifest signed under a
currently trusted release key and must preserve the initial offline recovery
verification key. If the routine release key is suspected compromised, use
the pre-pinned recovery key to authorize an emergency Runtime update. The
recovery key is not a routine fallback.

## R1/R2 rotation and customer support policy

Release Engineering must maintain a per-rotation plan containing the old and
new key IDs, Runtime release identifiers, publication dates, support status,
communications, and approval evidence.

1. **Before R1:** Generate and validate the new key; independently verify its
   public key and derived ID; prepare the ring and test it through the
   ADR-003-approved path. Confirm the authenticated online and offline
   distribution procedures and support plan are ready.
2. **R1:** Publish a signed Runtime with the old key `active` and the new key
   `verify-only`. Continue signing packages with the old key. Publish the
   same authenticated bundle through online and offline channels.
3. **R1 notice:** Announce the planned cutover, the minimum Runtime release
   that trusts the new package key, the customer's required update action,
   the applicable support dates, and the consequence that pre-R1 Runtimes
   reject new-key packages. Deliver the notice through each supported
   customer communication channel and include it with offline release
   material.
4. **R2 gate:** Do not activate the new key while any pre-R1 Runtime remains
   in the supported customer cohort. Release Engineering must record the
   cohort assessment and the applicable end-of-support date or customer
   exception before approving R2. If the gate is not met, extend R1 and
   continue old-key signing.
5. **R2:** Publish a signed Runtime with the new key `active` and the old key
   `verify-only`, then switch new package signing to the new key. State in
   release notes that new-key packages require R1 or later. A customer who
   has not installed R1 cannot verify those packages and must update before
   installing them.
6. **Old-key removal:** Keep the old key through the published support window
   for old-key packages and the required release overlap. Remove it only in a
   later authenticated Runtime release after the support window has ended.
   Record the removal release and the resulting rejection behavior.

The policy is release/support based, not based on customer wall-clock time.
ADR-004 requires overlap across R1 and R2; it does not set a universal
calendar duration. Release Engineering must choose and publish concrete dates
for each rotation using the product's supported-Runtime policy. No cutover
date or duration may be inferred from this draft. Offline customers receive
the new trust decision only after installing the corresponding authenticated
Runtime update.

## Emergency compromise procedure

1. Stop package signing with the affected key, suspend its signing access,
   preserve audit evidence, and notify the designated incident roles.
2. Generate and validate a replacement key through the controlled ceremony.
3. Prepare an emergency Runtime whose trust ring omits the compromised key
   and contains the replacement as the single active package key. Never keep
   the compromised key as verify-only.
4. Authenticate the emergency Runtime with the separate routine release key
   if it remains trustworthy; otherwise use the pre-pinned offline recovery
   key. Verify the complete release manifest and bundle before publication.
5. Distribute the same signed update online and offline. Tell customers which
   Runtime release removes trust, which packages are rejected, how to verify
   and install the emergency update, and that older/offline Runtimes remain
   exposed until updated.
6. Re-sign and republish packages that must remain supported. Record the
   incident decision, replacement key ID, affected releases, customer
   notices, and recovery verification.

This process cannot remotely revoke a key in an offline or unupdated Runtime.
The release notice must not imply universal or immediate revocation.

## Required per-release evidence

Before publication, retain in the controlled release record:

- The signed approval and change record for the Runtime and package trust ring.
- Exact Runtime bundle digest, byte length, trust-ring digest, manifest, and
  detached signature.
- The release key ID and verification result from the previously trusted
  verifier; no private key material.
- The online and offline artifacts' digest equality and successful
  verification results.
- The R1/R2 compatibility test results, support-cohort assessment, cutover
  decision, customer notice, and published support dates.
- For key ceremonies: HSM operation record, public key, derived key ID,
  independent recomputation, approvers, and key custody/backup evidence.
- For emergency actions: incident approval, affected key/package inventory,
  recovery-key use if applicable, and customer communication evidence.

## Maintainer ratification

The SPP maintainer ratified this policy on 2026-12-05 with status
`MAINTAINER_RATIFIED_EXTERNAL_VERIFICATION_WAIVED`. External Release
Engineering ratification, operational exercises, and third-party confirmation
are waived as prerequisites. The maintainer accepts the associated risk.
Product-specific values are maintained in restricted operational systems;
their omission here does not imply they are public or may be invented.

No evidence is claimed for HSM provisioning, backup restoration, release
exercises, or customer update procedures unless separately recorded in those
systems. ADR-003 and ADR-004 are accepted. Their acceptance does not authorize
Phase 3 or Runtime integration.

The following operational implementation records are not reproduced here.
They are maintained in restricted operational systems. Release Engineering
owns the operational decisions; Security/key custodians own the key/HSM
evidence; Product Support owns customer cohort and communications. They are
not prerequisites to this policy ratification.

| Operational area | Responsible decision owner | Operational records/evidence for execution |
|---|---|---|
| Package-signing key ceremony, generation service, production/non-production separation, custody roles, and approval procedure | Release Engineering and Security/key custodians | Approved service/HSM identifiers, role assignments in the controlled record, ceremony procedure and completed evidence |
| Runtime-release key generation and custody | Release Engineering and Security/key custodians | Separate service/partition, authorized operators/approvers, and ceremony evidence |
| Offline recovery-key generation and custody | Security/key custodians | Named custodian roles, offline location/control procedure, recovery authorization, and exercise evidence |
| HSM access, dual approval, audit, backup, and restoration | Security/key custodians | Product-specific access policy, two-person approval evidence, backup/restore procedure and completed restoration-test record |
| Initial Runtime authenticity and customer verifier | Release Engineering | Authenticated installer channel, independent fingerprint publication channel, approved verifier artifact, and tested customer instructions |
| Online/offline Runtime distribution and key transition | Release Engineering | Exact channels, artifact parity and verification evidence, transition authorization procedure, and rollback/support limitations |
| R1/R2 release plan and customer cutover | Release Engineering and Product Support | Release identifiers, target dates, supported-customer cohort, end-of-support/cutover deadline, exception process, and communication plan |
| Emergency compromise response | Security/key custodians and Release Engineering | Product incident contacts, emergency approval authority, recovery-key use procedure, publication channels, and exercise evidence |
| Published key fingerprints and customer verification instructions | Release Engineering | Actual fingerprints, independently authenticated publication locations, and validated instructions for online/offline customers |

No HSM identifiers, operator identities, private/public key material,
fingerprints, passwords, contacts, URLs, release dates, support deadlines, or
completed exercise results are published or inferred here. Successful local
Sodium tests are not operational verification.
