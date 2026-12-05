# Custom Ed25519 Final Independent Review Package

**Status:** Snapshot prepared for handoff; not delivered; review not started.  
**Preparation date:** 2026-12-05  
**Base Git commit:** `66bf7e710bde4b38343425170e6c4425cd767e73`  
**Snapshot directory:** `docs/architecture/review-snapshots/ed25519-final-66bf7e710bde4b38343425170e6c4425cd767e73/`  
**Checksum manifest:** `docs/architecture/CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-SHA256SUMS`  
**Checksum-manifest SHA-256:** `d900eff46c8ce9a814753795ff59b33a38faf426bbf981f60a143352ff39d091`

## Snapshot identity and scope

The Git commit identifies the source revision used by current CI; it does not
identify the complete review package, which includes copied test evidence
and documentation prepared after that commit. The checksum manifest is the
authoritative file list and identity for the exact snapshot. Verify every
entry and the manifest's own SHA-256 before review. No source, test, or
workflow code changed after the CI-tested commit; the package includes
updated documentation and the corresponding evidence artifacts.

The package contains the production field, point, and public-key validator
source; the mathematical design and security-review materials; arithmetic
bounds and scalar/subgroup tests; canonical decoding and positive/negative
fixtures; the independent affine oracle; compatibility workflows and
sanitized CI artifacts; Native Sodium boundary tests; performance results;
SAPI/deployment requirements; and the reviewer checklist.

The exact files are the manifest entries. Their source-relative paths are:

```text
.github/workflows/custom-ed25519-compatibility.yml
.github/workflows/native-sodium-evidence.yml
composer.json
composer.lock
docs/IMPLEMENTATION-STATUS.md
docs/TRD.md
docs/RUNTIME-SPEC.md
docs/architecture/ADR/ADR-003-ED25519-PROVIDER.md
docs/architecture/ADR/ADR-004-PUBLIC-KEY-ROTATION.md
docs/architecture/ADR/ADR-009-PHP-VERSION-POLICY.md
docs/architecture/ADR/ADR-012-DIAGNOSTICS.md
docs/architecture/CUSTOM-ED25519-ARCHITECTURE-DECISIONS.md
docs/architecture/CUSTOM-ED25519-INDEPENDENT-REVIEW-CHECKLIST.md
docs/architecture/CUSTOM-ED25519-PERFORMANCE-REVIEW.md
docs/architecture/CUSTOM-ED25519-RUNTIME-INTEGRATION-RECOMMENDATIONS.md
docs/architecture/CUSTOM-ED25519-SAPI-VERIFICATION-PLAN.md
docs/architecture/CUSTOM-ED25519-SCALAR-MULTIPLICATION-INVESTIGATION.md
docs/architecture/CUSTOM-ED25519-VALIDATOR-DESIGN.md
docs/architecture/CUSTOM-ED25519-VALIDATOR-SECURITY-REVIEW.md
docs/architecture/NATIVE-SODIUM-VALIDATION-EVIDENCE.md
docs/architecture/TEST-STRATEGY.md
packages/compiler/src/Spp/Crypto/Ed25519Field.php
packages/compiler/src/Spp/Crypto/Ed25519Point.php
packages/compiler/src/Spp/Crypto/Ed25519PublicKeyValidator.php
tests/custom-ed25519/Ed25519PointArithmeticTest.php
tests/custom-ed25519/Ed25519PublicKeyValidatorTest.php
tests/custom-ed25519/benchmark.php
tests/custom-ed25519/field-trace.php
tests/custom-ed25519/fixtures/deterministic-public-keys.json
tests/custom-ed25519/independent_oracle.py
tests/custom-ed25519/oracle-fixtures.php
tests/custom-ed25519/phpunit.xml
tests/custom-ed25519/performance-review-benchmark.php
tests/custom-ed25519/scalar-trace.php
tests/native-sodium/NativeSodiumEvidenceTest.php
tests/native-sodium/MaximumTranscript.php
tests/native-sodium/benchmark.php
tests/native-sodium/fixtures/public-key-vectors.php
tests/native-sodium/phpunit.xml
tests/native-sodium/probe.php
```

The manifest additionally enumerates the copied per-version evidence files
under `evidence/custom-ed25519/` and `evidence/native-sodium/`. The raw
custom-validator JUnit XML was deliberately not copied because it embeds
hosted-runner absolute paths. Its run remains accessible through the original
GitHub artifact; the package includes the path-free PHPUnit text output,
test summary, environment, independent-oracle output, and benchmark JSON.
Compiler and C-regression logs are accessible through their workflow run
pages; those workflows uploaded no separate artifacts.

## GitHub Actions evidence

All three current runs were `push` events on `main` and tested commit
`66bf7e710bde4b38343425170e6c4425cd767e73`.

| Workflow / run | Workflow file SHA-256 at tested commit | Result |
|---|---|---|
| [Custom Ed25519 Compatibility / `47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856) | `b46ddf1618a9c989b76563a008af87a7eefe7146baa82e6cd8c37b38115c756c` | All six PHP jobs passed |
| [Native Sodium Evidence / `47519589850`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850) | `6286119b2d88ce4a32f32846513ab6d30cd27860cef9dc436ea20e0901a6ab1f` | Six PHP jobs and four C jobs passed |
| [Compiler Compatibility / `47519589860`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589860) | `8e7dd60aa2fa9c28ae6dfd28ce6963fed1290ca56e83829b930f0c5e0e204672` | All six PHP jobs passed |

### Custom validator matrix

Each job ran Linux x86_64, PHP CLI, `PHP_INT_SIZE=8`; all jobs passed 12
tests / 1,148 assertions with zero failures, errors, or skips. Each
independent-oracle run reported 190 field comparisons, 32
deterministic-key classifications, and 326 scalar states for each of 11
traces.

| PHP | `PHP_INT_SIZE` | Tests | Oracle | 32-entry average/key | 32-entry pass | Peak memory | Artifact |
|---|---:|---|---|---:|---:|---:|---|
| 8.0.30 | 8 | 12 / 1,148; 0 skips | Pass | 0.206030 s | 6.593 s | 2,097,152 B | [15932771220](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856/artifacts/15932771220) |
| 8.1.34 | 8 | 12 / 1,148; 0 skips | Pass | 0.164448 s | 5.262 s | 2,097,152 B | [15931979409](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856/artifacts/15931979409) |
| 8.2.36 | 8 | 12 / 1,148; 0 skips | Pass | 0.271582 s | 8.691 s | 2,097,152 B | [15932940559](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856/artifacts/15932940559) |
| 8.3.37 | 8 | 12 / 1,148; 0 skips | Pass | 0.203406 s | 6.509 s | 2,097,152 B | [15932900664](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856/artifacts/15932900664) |
| 8.4.28 | 8 | 12 / 1,148; 0 skips | Pass | 0.161193 s | 5.158 s | 2,097,152 B | [15931734917](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856/artifacts/15931734917) |
| 8.5.13 | 8 | 12 / 1,148; 0 skips | Pass | 0.352744 s | 11.288 s | 2,097,152 B | [15932960694](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856/artifacts/15932960694) |

The CI job's SAPI is CLI; no FPM, Apache request, or WordPress test was
performed.

### Native Sodium and compiler matrices

Native Sodium ran on Linux x86_64 CLI, with `PHP_INT_SIZE=8`, Native Sodium
loaded, and libsodium 1.0.18 for all versions. Each PHP job passed 13 tests /
282 assertions with one no-Sodium subprocess skip.

| PHP | Native environment artifact | Native benchmark artifact |
|---|---|---|
| 8.0 | [15932720832](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932720832) | [15932770609](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932770609) |
| 8.1 | [15932765612](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932765612) | [15931868904](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15931868904) |
| 8.2 | [15932118082](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932118082) | [15932427477](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932427477) |
| 8.3 | [15932522734](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932522734) | [15932382518](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932382518) |
| 8.4 | [15931964229](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15931964229) | [15932577651](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932577651) |
| 8.5 | [15932053584](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932053584) | [15932158574](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850/artifacts/15932158574) |

The four C-regression jobs passed for libsodium 1.0.18-FINAL, 1.0.20-FINAL,
1.0.21-FINAL, and 1.0.22. They ran on `ubuntu-latest`; no PHP, SAPI,
`PHP_INT_SIZE`, or explicit architecture applies/is recorded for those C
jobs. No separate C artifacts were uploaded.

The compiler workflow passed 50 tests / 103 assertions on each PHP 8.0–8.5
job. It uses `ubuntu-latest` and `composer test` (PHP CLI), but does not
record `PHP_INT_SIZE` or runner architecture as explicit evidence. No
separate compiler artifacts were uploaded. The PHP 8.2 job log was retried
and verified: 50 tests / 103 assertions.

The previous Native Sodium and C-regression failures are historical:
`47518773438` failed while `autogen.sh` attempted to replace local
`config.sub`; the workflow fix preserves the generated local config scripts.
The current four-tag C matrix passed. Earlier Native Sodium run
`47429039053` also failed before the dependency and no-Sodium skip fixes; it
is superseded by `47519589850`.

## Local commands and results

On PHP 8.5.13 CLI, Linux x86_64, `PHP_INT_SIZE=8`, Native Sodium loaded, and
libsodium 1.0.18:

| Suite | Command | Result |
|---|---|---|
| Custom validator | `vendor/bin/phpunit --configuration tests/custom-ed25519/phpunit.xml` | 12 tests / 1,148 assertions, passed |
| Independent oracle | `python3 tests/custom-ed25519/independent_oracle.py --compare-field --compare-production --all-fixtures --php php` | 190 field comparisons; 32 deterministic-key classifications; 326 scalar states for each of 11 traces |
| Native Sodium | `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml` | 13 tests / 282 assertions, passed; one no-Sodium subprocess skip |
| Compiler | `composer test` | 50 tests / 103 assertions, passed |
| Phase 3 specification | `vendor/bin/phpunit --configuration tests/phase3/phpunit.xml` | 3 tests / 18 assertions, passed; specification only |

These are CLI results and do not establish web-SAPI compatibility.

## Historical manifest references

The previous manifests were preserved without edits:

- `CUSTOM-ED25519-AUDIT-SHA256SUMS`: file SHA-256
  `84baccb888883fc83e99b6906c125a52fddc7c07258d6affc42349a464b90663`;
  all entries currently verify.
- `CUSTOM-ED25519-INDEPENDENT-REVIEW-SHA256SUMS`: file SHA-256
  `664cca930b864602cedff57535714377d47b91f6c2b76785ecbc08b52012ea3b`;
  this historical manifest contains four stale file hashes and is not the
  identity of the current review snapshot.
- The previously cited digest
  `23509d410405f4e3cb5294414d7b9aa1e47a2c795cade3d2255e09e9db973c5c`
  was not found in this checkout and cannot be verified here.

## Secret and material review

The snapshot contains source, tests, public fixtures, and CI evidence only.
The deterministic seed material in test fixtures is public test data derived
from fixed fixture labels; it is not production key material. The snapshot
contains no production signing private key, production HSM credential,
customer data, or API token. The raw CI JUnit XML was excluded because it
contains hosted-runner absolute paths. Snapshot contents were scanned for
absolute local paths and common credential/private-key markers; any
exception or finding must be recorded before delivery.

## Independent reviewer handoff

The reviewer must be independent of the implementation author and must
examine the exact manifest-identified snapshot. Review fixed-limb arithmetic
and bounds, carry/underflow behavior, canonical decoding and negative zero,
point formulas/invariants, exact `[L]P`, small- and mixed-order rejection,
oracle independence, PHP integer semantics and PHP 8.0–8.5 evidence,
resource/error behavior, Native Sodium integration boundaries, and
64-bit-only enforcement. The detailed checklist is included in the snapshot.

The reviewer must report the snapshot digest, commit and worktree identity,
findings/severity, required corrections, remediation evidence, and one
disposition: `APPROVED`, `APPROVED_WITH_LIMITATIONS`, `REVISIONS_REQUIRED`,
or `REJECTED`. No reviewer has been named, the package has not been delivered,
and no review has started. No audit or approval is claimed.

## Handoff boundary

This package does not authorize Runtime or Trust Ring integration, Phase 3,
custom detached-signature verification, encryption, or a change to any ADR
approval status. Native PHP Sodium remains the only detached-signature
backend. Encryption remains disabled.
