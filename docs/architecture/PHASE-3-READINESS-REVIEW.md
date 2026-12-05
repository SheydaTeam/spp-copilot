# Phase 3 Readiness Review

**Review date:** 2026-12-05  
**Base Git commit for current CI:** `66bf7e710bde4b38343425170e6c4425cd767e73`  
**Phase 3 implementation:** Not started or authorized

## A. Custom validator

**Implementation status:** `CUSTOM_VALIDATOR_IMPLEMENTED_TESTS_PASS`. The
isolated custom Ed25519 validator passed the defined local tests and current
six-version compatibility matrix. This status does not mean independently
audited, production-approved, or integrated into Runtime or Trust Ring.

The immutable review snapshot is
`docs/architecture/review-snapshots/ed25519-final-66bf7e710bde4b38343425170e6c4425cd767e73/`.
Its exact identity is the SHA-256 manifest
`docs/architecture/CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-SHA256SUMS`;
manifest digest: `d900eff46c8ce9a814753795ff59b33a38faf426bbf981f60a143352ff39d091`.
The Git base alone
does not identify the full evidence snapshot.

Current custom Actions run
[`47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856)
passed PHP 8.0–8.5, all Linux x86_64 CLI with `PHP_INT_SIZE=8`, 12 tests /
1,148 assertions per version, no failures or skips. The independent oracle
reported 190 field comparisons, 32 deterministic-key classifications, and
326 scalar states for each of 11 traces per version. Per-version benchmarks
were 0.161–0.353 seconds per key for 32-key batches, or 5.158–11.288 seconds
per 32-key pass, with 2 MiB peak PHP memory. These are CI CLI timings, not
request-level measurements or an approved budget.

Current local verification used PHP 8.5.13 CLI, Linux x86_64,
`PHP_INT_SIZE=8`, Native Sodium/libsodium 1.0.18: custom validator 12 tests /
1,148 assertions; independent oracle 190 field comparisons, 32 key
classifications, and 326 scalar states for each of 11 traces; Native Sodium
13 tests / 282 assertions with one no-Sodium subprocess skip; compiler 50
tests / 103 assertions; Phase 3 specification suite 3 tests / 18 assertions.

## B. Architecture decisions

- PHP support remains 8.0–8.5; `PHP_INT_SIZE MUST equal 8.`
- PHP 32-bit is unsupported; no compatibility implementation is planned.
- Native PHP Sodium is the only permitted detached-signature verification
  backend. `sodium_compat`, OpenSSL, FFI, and other fallback providers remain
  prohibited.
- The custom validator is required for strict public-key validation but
  remains isolated and unaudited.
- Encryption remains disabled.
- No Runtime preflight, Trust Ring integration, package signing/verification,
  or Phase 3 implementation was added.

## C. ADR matrix

| ADR | Current status | Evidence/gate |
|---|---|---|
| ADR-001 | Accepted; outer-container layout only | Does not authorize implementation |
| ADR-002 | Accepted | Canonical transcript decision; does not authorize implementation |
| ADR-003 | Proposed | Native Sodium CLI matrix passed. Actual customer-SAPI/Runtime preflight evidence, independent validator review, deployment constraints, performance decision, and explicit maintainer approval remain |
| ADR-004 | Proposed | Isolated strict validator tests pass; independent review, Trust Ring design/integration-facing tests after separate authorization, Release Engineering ratification, and explicit maintainer approval remain |
| ADR-005 | Proposed | Encryption disabled; no encryption implementation |
| ADR-009 | Proposed | PHP version/architecture evidence does not change its status |
| ADR-011 | Proposed | Runtime packaging remains unimplemented |
| ADR-012 | Proposed | No diagnostic registration or Runtime preflight was implemented |
| ADR-013 | Accepted | Does not authorize Phase 3 |
| ADR-014 | Proposed | Revised schema still requires explicit maintainer review/approval |

No ADR status was changed by this preparation.

## D. Release Engineering

The maintainer confirmed personal responsibility for Release Engineering
ratification. The runbook remains a draft. The new
`docs/RELEASE-ENGINEERING-RATIFICATION-CHECKLIST.md` identifies documented
generic procedures, missing product-specific values, and missing exercise
evidence. No item is marked `APPROVED`; explicit maintainer sign-off remains
required.

## E. Independent review

The maintainer approved proceeding with independent review. The final
manifest-bound snapshot and reviewer handoff have been prepared, but no
reviewer identity or delivery receipt is recorded. Review has not started;
no findings, remediation evidence, or final approval have been received.
This preparation is not an audit.

## F. Final readiness status

`BLOCKED_BY_MULTIPLE_GATES`

Independent cryptographic review, Release Engineering ratification,
explicit ADR decisions, and actual website/installer SAPI evidence remain
open. This status does not itself authorize Phase 3.
