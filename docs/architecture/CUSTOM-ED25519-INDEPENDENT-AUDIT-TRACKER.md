# Custom Ed25519 Independent Audit Tracker

## Status

**Status:** `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER`

**Decision date:** 2026-12-05

The maintainer explicitly waived independent external cryptographic audit as
a prerequisite and accepts the risk of using the custom Ed25519 public-key
validator without that audit. Internal correctness evidence remains
available. No independent audit was performed; there are no external audit
findings or reviewer disposition.

| Stage | Status | Evidence |
|---|---|---|
| Independent audit prerequisite | **WAIVED BY MAINTAINER** | `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER`; risk explicitly accepted |
| Reviewer selected / snapshot delivered | **NOT REQUIRED; NOT RECORDED** | No reviewer identity or delivery receipt |
| Independent audit performed | **NO** | No review commencement or completion evidence |
| External audit findings | **NONE** | No audit was performed |
| Internal correctness evidence | **AVAILABLE** | Test, oracle, compatibility, regression, and source-review evidence summarized in implementation status and validator review |

## Preserved review scope (not an open prerequisite)

If an independent review is conducted in the future, the reviewer should be
independent of the implementation author and not rely on production
arithmetic as the only reference implementation. The intended review scope
uses the exact files enumerated by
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

This waiver is not an audit result, approval, certification, or claim of
independent review. Passing CI does not substitute for an audit. The waiver
does not authorize Runtime or Trust Ring integration, Phase 3, custom
signature verification, or encryption.
