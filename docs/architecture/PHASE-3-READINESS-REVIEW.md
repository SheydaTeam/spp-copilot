# Phase 3 Readiness Review

**Review date:** 2026-12-05

**Base Git commit for current CI:** `66bf7e710bde4b38343425170e6c4425cd767e73`

**Phase 3 implementation:** Not started or authorized

**External audit:** `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER`; no audit occurred.

**Release Engineering:** `MAINTAINER_RATIFIED_EXTERNAL_VERIFICATION_WAIVED`;
policy ratified by maintainer on 2026-12-05.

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
- The custom validator is required for strict public-key validation and
  remains isolated. Independent external audit was waived, not completed;
  the maintainer accepts the unaudited-validator risk.
- Encryption remains disabled.
- No Runtime preflight, Trust Ring integration, package signing/verification,
  or Phase 3 implementation was added.

## C. ADR matrix

| ADR | Current status | Evidence/gate |
|---|---|---|
| ADR-001 | Accepted; outer-container layout only | Does not authorize implementation |
| ADR-002 | Accepted | Canonical transcript decision; does not authorize implementation |
| ADR-003 | Accepted by maintainer on 2026-12-05 | Native PHP Sodium is the sole detached-signature provider; custom SPP validator is the strict public-key validation component. Unrun Runtime/SAPI tests remain unverified |
| ADR-004 | Accepted by maintainer on 2026-12-05 | Key validation, trust ring, rotation, compromise response, offline/rollback requirements accepted; integration-facing Runtime tests remain future work |
| ADR-005 | Proposed | Encryption disabled; no encryption implementation |
| ADR-009 | Proposed | PHP version/architecture evidence does not change its status |
| ADR-011 | Proposed | Runtime packaging remains unimplemented |
| ADR-012 | Proposed | No diagnostic registration or Runtime preflight was implemented |
| ADR-013 | Accepted | Does not authorize Phase 3 |
| ADR-014 | Accepted by maintainer on 2026-12-05 | Complete revised specification accepted, including corrected CBM and 148-byte META fixtures; does not authorize implementation |

ADR-003/004/014 acceptance does not authorize implementation. No required
Phase 3 architecture ADR approval remains open. Separate maintainer
implementation authorization is still required.

## D. Release Engineering

The maintainer ratified the Release Engineering policy on 2026-12-05 and
accepts the risk of proceeding without external operational verification.
External verification is waived. Product-specific operational values are
maintained in restricted operational systems. Operational evidence is
unavailable in this repository or not required for this approval; no HSM,
backup-restoration, release, or customer-update exercise is claimed as
executed.

## E. Independent review

The maintainer waived the independent external cryptographic audit
prerequisite under `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER` and accepts the risk
of using the unaudited validator. The manifest-bound snapshot and historical
handoff records remain preserved. No reviewer was selected, no review started,
and no external audit or findings exist. The waiver is not an audit result.

## F. Final readiness status

`READY_FOR_MAINTAINER_PHASE_3_AUTHORIZATION`

ADR-014 is accepted. No other mandatory Phase 3 prerequisite remains open in
this review: external audit and external Release Engineering verification
were waived by the maintainer, while unexecuted PHP-FPM, Apache, and WordPress
SAPI evidence remains explicitly unverified. This readiness status is not
implementation authorization; Phase 3 has not started.
