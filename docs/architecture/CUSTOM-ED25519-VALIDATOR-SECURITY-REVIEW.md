# Custom Ed25519 Public-Key Validator Security Review

**Status:** Correctness regressions repaired; compatibility and independent security review remain open

## Scope

This component is intended to validate public Ed25519 keys before trust-ring
admission or Native Sodium signature verification. It does not sign, decrypt,
generate private keys, or verify detached signatures.

## Implementation boundary

- Native PHP Sodium remains the sole detached-signature implementation.
- The custom component uses fixed-width byte arithmetic without GMP,
  BCMath, FFI, extensions, or a custom binary module.
- No `sodium_compat`, OpenSSL fallback, Pure-PHP signature implementation,
  or fallback provider is permitted.
- The implementation is not independently audited.

## Threat model

Untrusted inputs are 32-byte public-key records, malformed encodings, wrong-
length strings, and WordPress/package-supplied data. Trust-ring data is never
normalized. Internal arithmetic errors and unsupported architectures return
false.

## Correctness investigation

The original custom suite found a deterministic prime-order public key for
which the implemented `[L]P` result was not identity. An independent
arbitrary-precision affine Edwards oracle established that the exact key is a
valid non-identity prime-order point. The first production divergence was a
doubling at scalar bit 116: subtraction underflow trimmed a high zero byte,
and the next field multiplication treated the 31-byte value as zero.

`Ed25519Field::subtract()` now restores the fixed 32-byte width in that
underflow branch. Focused tests fail before and pass after the correction.
The independent Python oracle compares 190 field boundary/deterministic
random cases and each scalar double/add state for the failing fixture, both
RFC keys, all seven mixed-order fixtures, and the standard base point. The
local PHP 8.0.30-8.5.13 CLI custom suites pass the stored RFC, malformed,
small-order, mixed-order, and non-canonical vectors.
Exact reproduction details and commands are in
`CUSTOM-ED25519-SCALAR-MULTIPLICATION-INVESTIGATION.md`.

The custom suite and independent field/scalar oracle have passed locally on
PHP 8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI. A fresh PHP 8.5
run passed 12 tests / 1,148 assertions, 190 field comparisons, all 32 fixture
classifications, and 326 scalar states for each of the 11 selected point
traces. This remains non-CI evidence: GitHub `main` does not contain the
dedicated workflow, and dispatch returned HTTP 404. The
current code also rejects 32-bit PHP through an explicit `PHP_INT_SIZE`
guard, although project requirements do not declare an architecture policy
and byte-operation bounds fit signed 32-bit integers. No 32-bit runtime was
available. That architecture question remains a maintainer decision.

The current status is
`CUSTOM_VALIDATOR_CORRECTNESS_CONFIRMED_PENDING_COMPATIBILITY`. This is not
an approval for production use or Runtime trust-ring integration, and no
independent cryptographic audit has occurred.

## Arithmetic invariants

The implementation uses 32-byte little-endian field elements, base-256
schoolbook multiplication, canonical modular reduction, projective point
addition, and fixed binary scalar multiplication. Field operations must preserve canonical 32-byte values, and extended
coordinates must preserve `X*Y == Z*T mod p`. The observed defect showed that
passing positive RFC keys and malformed-vector tests alone did not establish
correct scalar multiplication.

## Required before release

1. Execute the dedicated GitHub Actions PHP 8.0-8.5 workflow and retain its
   per-version artifacts after it is committed and pushed to an authorized
   branch. Local CLI matrix results are recorded, but no workflow run URL
   exists.
2. Expand arithmetic/property and fuzz coverage beyond the recorded 190 field
   cases and selected scalar/group vectors.
3. Obtain a maintainer decision on 32-bit support or an approved 64-bit
   architecture requirement; do not change the existing guard before then.
4. Review the byte arithmetic, reduction bounds, decoder, and group formulas
   in fresh independent security review.
5. Complete an independent cryptographic audit before any production use.
6. Keep the validator out of Runtime, Package Loader, and trust rings unless
   separately authorized after compatibility and review gates close.

The reproducible test and benchmark matrix, exact source digest, and reviewer
checklist are in `CUSTOM-ED25519-INDEPENDENT-REVIEW-PACKAGE.md` and
`CUSTOM-ED25519-INDEPENDENT-REVIEW-CHECKLIST.md`.

The 32-bit architecture comparison, cold/repeated performance analysis, and
SAPI evidence plan are recorded in
`CUSTOM-ED25519-ARCHITECTURE-DECISIONS.md`,
`CUSTOM-ED25519-PERFORMANCE-REVIEW.md`, and
`CUSTOM-ED25519-SAPI-VERIFICATION-PLAN.md`.

No cache or persistent trust decision may be added. Native PHP Sodium remains
the detached-signature backend; this isolated public-key component does not
resolve Native Sodium's separate strict-key evidence gap or alter ADR-003 or
ADR-004 approval status.
