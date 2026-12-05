# Custom Ed25519 Validator — Independent Reviewer Checklist

**Status:** `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER`. This checklist is retained
as a record of the intended review scope. No independent audit was performed,
and the maintainer's waiver is not an audit result.

Review the exact snapshot identified by
`CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-SHA256SUMS`, not the current working
tree. The older `CUSTOM-ED25519-AUDIT-SHA256SUMS` and
`CUSTOM-ED25519-INDEPENDENT-REVIEW-SHA256SUMS` are preserved as historical
manifests and are not the identity of this final snapshot. Do not treat
passing tests, the author's analysis, or this checklist as proof of
cryptographic security. Record each item as **verified**, **finding**, or
**not assessed**, with independent evidence.

If an independent review is conducted in the future, the reviewer should be a
cryptography/security specialist who did not implement or author the
validator. The implementation author must not self-approve the cryptographic
design or represent an audit as completed.

## Source and reproducibility

- [ ] Recompute every SHA-256 entry and the manifest digest before review.
- [ ] Confirm the reviewed worktree has no unrecorded source or fixture
  changes.
- [ ] Re-run the exact PHP 8.0-8.5 commands and record PHP version,
  `PHP_INT_SIZE`, OS, architecture, SAPI, test counts, failures, skips, and
  workflow URLs separately from local results.
- [ ] Record the base commit and full source-snapshot manifest digest; verify
  review-document hashes separately.
- [ ] Confirm all runs use the same source revision, Composer lock, and
  deterministic fixtures.
- [ ] Verify custom arithmetic tests do not depend on Sodium or any
  userland compatibility implementation.

## Field arithmetic and bounds

- [ ] Independently verify little-endian encoding, canonical normalization,
  comparisons, add/subtract, negate, multiply, square, inversion, and
  exponentiation modulo `p = 2^255 - 19`.
- [ ] Inspect subtraction underflow and confirm the exact 32-byte regression
  remains unchanged.
- [ ] Re-derive bounds for schoolbook coefficients, carry propagation,
  reduction folds, correction subtractions, array lengths, shifts, and
  integer conversions.
- [ ] Verify `PHP_INT_SIZE === 8` guards run before field and point
  cryptographic operations. Mathematical bounds that fit 32-bit integers do
  not override the approved 64-bit-only product policy.
- [ ] Exercise byte-boundary, p/p+1, maximum-value, carry, reduction,
  serialization, and deserialization edge cases against an independent
  arbitrary-precision oracle.
- [ ] Check the independent oracle does not import or reproduce production
  limb or projective code.

## Point arithmetic and subgroup validation

- [ ] Re-derive the extended-coordinate invariant
  `x=X/Z`, `y=Y/Z`, `T=XY/Z` and the identity representation.
- [ ] Verify each addition formula and sign for the `a=-1` Edwards curve.
- [ ] Verify doubling through addition, projective equality, and zero-Z
  behavior.
- [ ] Inspect `isIdentity()` separately and prove invalid zero-Z projective
  states cannot be accepted as the identity.
- [ ] Check identity, inverse, commutativity, associativity, and base-point
  scalar vectors against an independent implementation.
- [ ] Confirm scalar byte order, bit indexing, fixed 253-bit loop, and exact
  little-endian `L` constant.
- [ ] Confirm the implementation does not reduce L before computing `[L]P`.
- [ ] Confirm acceptance requires both non-identity P and `[L]P == identity`;
  verify small-order and mixed-order points are rejected.
- [ ] Compare every available production scalar trace with the independent
  affine oracle and investigate any divergence.

## Decoder and encoding edge cases

- [ ] Verify exact 32-byte input length is checked before decoding.
- [ ] Verify y is rejected unless `y < p`; ensure no non-canonical modular
  normalization is accepted.
- [ ] Independently derive and check x-root recovery and both square-root
  conditions.
- [ ] Verify sign-bit selection, negative-zero rejection, byte-for-byte
  round-trip encoding, and the curve equation.
- [ ] Run all 38 non-canonical y/sign fixtures and all negative-zero cases.
- [ ] Run RFC 8032 positives, malformed encodings, identity, all small-order
  vectors, seven P_k mixed-order vectors, the upstream
  `090000...0000` vector, and the original index-6 regression fixture.
- [ ] Confirm fixture classifications and expected results are not silently
  rewritten during review.

## PHP behavior, errors, and resource bounds

- [ ] Inspect PHP integer promotions, `ord`/`chr`, `intdiv`, bit shifts,
  strings, arrays, `hex2bin`, `hash_equals`, and exception behavior on every
  supported runtime.
- [ ] Confirm the maintainer-approved policy: `PHP_INT_SIZE MUST equal 8.`
  32-bit PHP environments are unsupported. Any future 32-bit proposal requires
  a new approved architecture decision, independent arithmetic design, and
  complete security and compatibility review.
- [ ] Confirm no attacker-controlled input can increase scalar iteration
  count, exponent size, array allocation, or loop bounds beyond the fixed
  limits.
- [ ] Verify malformed lengths, invalid encodings, and deterministic random
  inputs return false without uncontrolled exceptions.
- [ ] Review the broad `Throwable` catch for accidental masking of internal
  invariant failures and confirm fail-closed behavior is intentional.
- [ ] Confirm no persistent caching or state has been introduced.

## Benchmarks and release gates

- [ ] Reproduce 1-, 2-, 3-, 5-, 10-, 20-, and 32-entry measurements on each
  supported PHP version; record cold process wall time, validator-body time,
  repeated-in-process time, average per key, peak memory, field-operation
  counts, point additions/doublings, and SAPI.
- [ ] Assess the observed 5.158-11.288 second 32-entry CI CLI passes and
  earlier 4.425-4.664 second local repeated passes against a
  maintainer-approved performance budget.
- [ ] Keep local CLI benchmarks distinct from FPM/Apache or full-request
  measurements.
- [ ] Treat PHP-FPM, Apache PHP, and WordPress as `NOT RUN` unless their actual
  request paths were exercised; module availability is not request evidence.
- [ ] Do not claim an independent audit, approve ADR-003/ADR-004, or authorize
  Runtime/Trust Ring integration based solely on this review package.
- [ ] Keep signing, custom signature verification, encryption, and Phase 3
  packaging out of scope.

## Reviewer outcome

- Reviewer:
- Date:
- Verified source manifest digest:
- PHP/SAPI environments actually executed:
- Findings and severity:
- Unresolved questions:
- Recommendation (no integration authorization implied):
