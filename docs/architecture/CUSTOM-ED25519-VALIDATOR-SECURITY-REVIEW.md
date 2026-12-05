# Custom Ed25519 Public-Key Validator Security Review

**Status:** `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER`; internal tests and the PHP
8.0–8.5 CLI compatibility matrix pass. No independent external audit was
performed; the maintainer accepts the associated risk.

## Current evidence update — 2026-12-05

GitHub Actions run
[`47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856)
passed all six PHP 8.0–8.5 jobs at source commit
`66bf7e710bde4b38343425170e6c4425cd767e73`. Every job recorded Linux
x86_64 CLI, `PHP_INT_SIZE=8`, 12 tests / 1,148 assertions, and no failures or
skips. The independent oracle reported 190 field comparisons, all 32
deterministic-key classifications, and 326 scalar states for each of 11
selected traces.

The current implementation status is
`CUSTOM_VALIDATOR_IMPLEMENTED_TESTS_PASS`. This means the defined tests and
six-version compatibility matrix passed; it is not production approval or
Runtime/Trust Ring integration. The independent audit was waived, not
performed; there are no external findings or disposition. Actual
website/installer SAPI execution remains unverified.

The product supports PHP 8.0–8.5 on 64-bit PHP only.
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. This is
an approved product compatibility policy, not an implementation limitation.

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
traces. GitHub Actions run `47515256657` passed all six PHP 8.0–8.5 jobs at
source revision `ff40af1669523c43b76c561d1e2433e89a2bab36`; it does not
validate changes made after that revision. The validator rejects unsupported
architecture through its explicit `PHP_INT_SIZE` guard; the field and point
arithmetic APIs enforce the same guard before cryptographic operations. No
32-bit runtime was tested because 32-bit PHP is unsupported. Arithmetic
bounds that fit signed 32-bit integers do not alter the approved product
policy.

The historical status `CUSTOM_VALIDATOR_CORRECTNESS_CONFIRMED_PENDING_COMPATIBILITY`
was superseded by the current test status above. No 32-bit runtime was tested
because PHP 32-bit is unsupported.

## Arithmetic invariants

The implementation uses 32-byte little-endian field elements, base-256
schoolbook multiplication, canonical modular reduction, projective point
addition, and fixed binary scalar multiplication. Field operations must preserve canonical 32-byte values, and extended
coordinates must preserve `X*Y == Z*T mod p`. The observed defect showed that
passing positive RFC keys and malformed-vector tests alone did not establish
correct scalar multiplication.

## Maintainer decision and remaining limits

The maintainer explicitly waived an independent external cryptographic audit
as a prerequisite and accepts the risk of using this unaudited custom
validator. Status: `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER`. Internal mathematical
tests, independent affine-oracle comparisons, PHP compatibility tests,
regression tests, and source review remain the available evidence. No
independent audit was performed and no external audit findings exist.

The approved 64-bit-only policy remains mandatory. No 32-bit support is
planned; future support would require a new maintainer-approved architecture
decision, independent arithmetic design, and complete security and
compatibility review. The recorded test evidence does not establish
PHP-FPM/Apache/WordPress SAPI behavior.

The validator remains isolated and is not authorized for Runtime, Package
Loader, or Trust Ring integration. Any such work requires separate
implementation authorization; audit waiver and ADR acceptance do not start
Phase 3.

The reproducible test and benchmark matrix, exact source digest, and reviewer
checklist are in `CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md` and
`CUSTOM-ED25519-INDEPENDENT-REVIEW-CHECKLIST.md`.

The approved 64-bit architecture policy, cold/repeated performance analysis,
and SAPI evidence plan are recorded in
`CUSTOM-ED25519-ARCHITECTURE-DECISIONS.md`,
`CUSTOM-ED25519-PERFORMANCE-REVIEW.md`, and
`CUSTOM-ED25519-SAPI-VERIFICATION-PLAN.md`.

No cache or persistent trust decision may be added. Native PHP Sodium is the
sole detached-signature backend; the custom validator is the separate strict
key-validation component. ADR-003 and ADR-004 are accepted by the maintainer,
with the unaudited-validator risk explicitly accepted. This does not claim
external audit or unexecuted SAPI tests, and does not authorize integration.
