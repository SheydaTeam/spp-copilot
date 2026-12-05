# Custom Ed25519 Independent Audit Tracker

## Status

The maintainer approved proceeding with an independent cryptographic review.
That approval does not mean a reviewer has been selected, the snapshot has
been delivered, or an audit has begun. No reviewer identity, delivery
receipt, findings, or disposition is recorded.

| Stage | Status | Evidence |
|---|---|---|
| Reviewer engagement approved | **APPROVED TO PROCEED** | Maintainer direction in the current task |
| Reviewer selected | **NOT RECORDED** | No reviewer identity supplied |
| Immutable snapshot prepared | **PREPARED** | `CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md` and its checksum manifest; see manifest digest in that package record |
| Snapshot delivered | **NOT DELIVERED** | No recipient or delivery receipt recorded |
| Review started | **NOT STARTED** | No review commencement evidence |
| Findings received | **NOT RECEIVED** | No written findings |
| Findings resolved | **NOT APPLICABLE** | Findings have not been received |
| Final approval received | **NOT RECEIVED** | No final reviewer disposition |

## Reviewer independence and scope

The reviewer must be independent of the implementation author and must not
rely on the production arithmetic as the only reference implementation. The
reviewer should receive the exact files enumerated by
`CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-SHA256SUMS`, verify that manifest,
and record the reviewed snapshot identity before analysis.

Review these areas independently:

1. Fixed-limb field arithmetic and intermediate integer bounds.
2. Carry propagation, subtraction, underflow, reduction, and serialization.
3. Canonical compressed-point decoding and negative-zero rejection.
4. Point addition, doubling, extended-coordinate invariants, and identity handling.
5. Scalar multiplication and exact `[L]P` subgroup validation.
6. Identity, small-order, mixed-order, and non-canonical point rejection.
7. Independence and correctness of the affine mathematical oracle.
8. PHP integer semantics and PHP 8.0–8.5 compatibility evidence.
9. Fail-closed error handling, resource bounds, and malformed-input behavior.
10. Native Sodium integration boundary; no custom detached-signature verification.
11. Enforcement of `PHP_INT_SIZE MUST equal 8.` and the 64-bit-only policy.
12. Performance evidence and the absence of an approved Runtime performance budget.

The reviewer must record:

- The exact snapshot checksum-manifest digest and verified file list.
- Base Git commit and the distinction between that commit and the
  manifest-identified snapshot.
- PHP version, `PHP_INT_SIZE`, OS, architecture, and SAPI for any executed test.
- Findings, severity, affected files, required corrections, and remediation evidence.
- One final disposition: `APPROVED`, `APPROVED_WITH_LIMITATIONS`,
  `REVISIONS_REQUIRED`, or `REJECTED`.

Passing CI, delivery, silence, or initial reviewer acceptance is not approval.
No disposition authorizes Runtime or Trust Ring integration, Phase 3, custom
signature verification, or encryption.
