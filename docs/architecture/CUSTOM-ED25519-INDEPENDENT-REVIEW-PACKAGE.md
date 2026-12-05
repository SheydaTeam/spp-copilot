# Custom Ed25519 Validator — Independent Review Package

**Status:** `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER` (2026-12-05). No independent
external security audit has occurred. The maintainer accepts the risk of
using the custom validator without one. This package is retained as a record
of available evidence; it does not claim independent review or authorize
production integration.

## Review objective and boundaries

Review the isolated custom Ed25519 **public-key validator** for arithmetic,
encoding, subgroup, PHP runtime, error-handling, and resource-bound correctness.
The component accepts a raw public-key encoding and checks whether it is a
canonical, non-identity point in the Ed25519 prime-order subgroup. It does not
sign, decrypt, or verify signatures.

The approved product policy supports PHP 8.0–8.5 on 64-bit PHP only:
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.
The custom validator remains isolated and is not authorized for Runtime,
Package Loader, or Trust Ring integration. Do not start Phase 3. Native
Sodium is the accepted detached-signature verification backend; strict key
validation is assigned to the separate custom SPP validator.

## Immutable source identity

- Base Git revision: `ff40af1669523c43b76c561d1e2433e89a2bab36`
  (`main`, equal to `origin/main` at the pre-update evidence inspection).
- The worktree is dirty for this audit-preparation update; the base commit
  alone does **not** identify the
  reviewed implementation. The complete worktree source snapshot is
  identified by `CUSTOM-ED25519-AUDIT-SHA256SUMS`; it intentionally excludes
  unrelated files and this package document, which references that manifest.
- The prior review manifest
  `CUSTOM-ED25519-INDEPENDENT-REVIEW-SHA256SUMS` contains 19 entries: the two
  custom/native workflow files, `composer.json`/`composer.lock`, the three
  validator source files, custom point/validator tests and helper scripts,
  the deterministic fixture file, and Native Sodium test/fixture/probe files.
  It does **not** contain design, security review, investigation, package,
  checklist, ADR, implementation-status, or test-strategy documents.
- Its exact paths are:

  ```text
  .github/workflows/custom-ed25519-compatibility.yml
  .github/workflows/native-sodium-evidence.yml
  composer.json
  composer.lock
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
  tests/custom-ed25519/scalar-trace.php
  tests/native-sodium/NativeSodiumEvidenceTest.php
  tests/native-sodium/fixtures/public-key-vectors.php
  tests/native-sodium/probe.php
  ```
- SHA-256 of that manifest: `664cca930b864602cedff57535714377d47b91f6c2b76785ecbc08b52012ea3b`.
- The expanded snapshot manifest `CUSTOM-ED25519-AUDIT-SHA256SUMS` covers 29
  files: validator source, the custom arithmetic/validator tests and oracle
  harnesses, deterministic key fixture, benchmark scripts, compatibility
  workflow, dependency manifests, design/security/investigation documents,
  reviewer checklist, ADRs, status/test strategy, and the prior manifest.
  Its SHA-256 is
  `84baccb888883fc83e99b6906c125a52fddc7c07258d6affc42349a464b90663`.
  It excludes itself and this package document; verify every listed file with
  `sha256sum -c docs/architecture/CUSTOM-ED25519-AUDIT-SHA256SUMS`.
- That prior manifest still verifies, but is not a Git commit or a complete
  documentation snapshot. Verify both manifests before review. Any changed
  source or fixture requires a new snapshot manifest and rerun of affected
  tests.

## Mathematical design summary

**Field representation and bounds.** Field elements are 32-byte
little-endian encodings modulo `p = 2^255 - 19`. Inputs to field operations
are normalized to exactly 32 bytes. Schoolbook multiplication receives at
most 32 bytes per operand and allocates at most 64 raw coefficient slots.
Each raw coefficient is at most `32 * 255^2 = 2,080,800`; carry propagation
remains below 8,200. Byte additions are at most 511, and the one-byte
`19 * high` reduction product is at most 4,845 before carry. These values fit
signed 32-bit integers by source-bound analysis; this is not a 32-bit runtime
test. The fixed-width subtraction-underflow regression is documented in
`CUSTOM-ED25519-SCALAR-MULTIPLICATION-INVESTIGATION.md`.

**Addition and doubling.** Points use extended coordinates
`(X,Y,Z,T)`, with `x=X/Z`, `y=Y/Z`, and `T=XY/Z`. Identity is `(0,1,1,0)`.
Addition uses the complete formulas for `-x^2 + y^2 = 1 + d*x^2*y^2`:

```text
A = (Y1-X1)*(Y2-X2)     B = (Y1+X1)*(Y2+X2)
C = 2*d*T1*T2           D = 2*Z1*Z2
E = B-A                  F = D-C
G = D+C                  H = B+A
X3 = E*F                 Y3 = G*H
Z3 = F*G                 T3 = E*H
```

Doubling invokes the same addition formula with both operands equal. Projective
equality cross-multiplies X and Y coordinates and rejects zero Z.

**Scalar multiplication and subgroup check.** The validator uses the exact
little-endian group order
`L = 2^252 + 27742317777372353535851937790883648493`:

```text
edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010
```

It does not reduce L. Scalar multiplication consumes bits 252 through 0 in a
fixed loop of 253 doubles and conditional additions. The key is accepted only
if it is not the identity and exact `[L]P` is identity.

**Canonical decoder.** The public input must be exactly 32 bytes. The decoder
splits the top bit as the x-sign bit and requires the little-endian y value to
be `< p`, without modular normalization. It recovers x using the
`p mod 8 == 5` square-root path, verifies both candidate-root conditions,
rejects negative zero, re-encodes and compares the complete 32-byte input,
and verifies the Edwards curve equation before subgroup multiplication.

## Independent oracle and fixtures

`tests/custom-ed25519/independent_oracle.py` implements arbitrary-precision
Python affine Edwards arithmetic. It does not reuse the production byte
limbs, extended-coordinate formulas, or scalar loop. The PHP trace harness
exposes production intermediate scalar states only for comparison; the
expected affine states are computed independently.

The checked-in deterministic key data is
`tests/custom-ed25519/fixtures/deterministic-public-keys.json`. Its seed rule
is SHA-256 of the UTF-8 bytes `SPP strict validation fixture ` followed by the
decimal index. The original index-6 seed and 32-byte public key are preserved
exactly:

- Seed: `8a325db9d7950c47ada9cb61961366d720c2908be84022a0ae9f39f71908b036`
- Public key: `016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f87`

The validator suite also covers the stored RFC 8032 positive vectors,
negative and malformed vectors, all 38 non-canonical y/sign encodings,
negative-zero encodings, small-order points, seven independently derived
mixed-order P_k fixtures, the upstream `090000...0000` vector, and 1,000
deterministic 32-byte inputs. Point tests cover identity, addition, doubling,
equality, group laws, and base-point scalar vectors. A field test also checks
fixed-width serialization/deserialization and high sign-bit masking.

## Local PHP 8.0-8.5 results

All rows used the same worktree source and deterministic fixtures. Every local
run was Linux x86_64, `PHP_INT_SIZE=8`, CLI. The exact PHP releases were:

| PHP version | `PHP_INT_SIZE` | OS | Architecture | SAPI | Custom suite | Independent oracle | GitHub Actions run URL |
|---|---:|---|---|---|---|---|---|
| 8.0.30 | 8 | Linux | x86_64 | CLI | PASS, 12 tests / 1,148 assertions | PASS, 190 field cases; 11 traces | NOT RUN |
| 8.1.34 | 8 | Linux | x86_64 | CLI | PASS, 12 tests / 1,148 assertions | PASS, 190 field cases; 11 traces | NOT RUN |
| 8.2.36 | 8 | Linux | x86_64 | CLI | PASS, 12 tests / 1,148 assertions | PASS, 190 field cases; 11 traces | NOT RUN |
| 8.3.6 | 8 | Linux | x86_64 | CLI | PASS, 12 tests / 1,148 assertions | PASS, 190 field cases; 11 traces | NOT RUN |
| 8.4.28 | 8 | Linux | x86_64 | CLI | PASS, 12 tests / 1,148 assertions | PASS, 190 field cases; 11 traces | NOT RUN |
| 8.5.13 | 8 | Linux | x86_64 | CLI | PASS, 12 tests / 1,148 assertions | PASS, 190 field cases; 11 traces | NOT RUN |

GitHub Actions run `47515256657` completed successfully for PHP 8.0,
8.1, 8.2, 8.3, 8.4, and 8.5 at source revision
`ff40af1669523c43b76c561d1e2433e89a2bab36`.
URL: https://github.com/SheydaTeam/spp-copilot/actions/runs/47515256657
All six jobs passed the custom PHPUnit suite and independent oracle and
uploaded per-version evidence artifacts.

For each version, the independent oracle classified all 32 deterministic keys
as canonical, on-curve, non-identity prime-order points. It compared 326
production scalar states for each of the failing fixture, two RFC vectors,
seven mixed-order points, and the base point. No disagreement occurred.
Failure and skip counts for the custom PHPUnit suite were zero.

The dedicated workflow is
`.github/workflows/custom-ed25519-compatibility.yml`. It records the exact
PHP build, integer size, OS, architecture, SAPI, source revision, test
commands, PHPUnit summary, oracle output, benchmark JSON, and workflow URL in
per-version artifacts. It is not present on GitHub `main`; `gh workflow run`
returned HTTP 404. The file is uncommitted locally, so it cannot produce
evidence for this worktree until committed and pushed to an authorized branch.
No remote CI result, run URL, or artifact URL is claimed.

Reproduce on an installed PHP version with:

```sh
composer install --prefer-dist --no-progress --no-interaction
composer check-platform-reqs
vendor/bin/phpunit --configuration tests/custom-ed25519/phpunit.xml --do-not-cache-result
python3 tests/custom-ed25519/independent_oracle.py \
  --compare-field --compare-production --all-fixtures --php php
php tests/custom-ed25519/benchmark.php
php tests/custom-ed25519/performance-review-benchmark.php
```

## Benchmark results

`tests/custom-ed25519/benchmark.php` validates the first 1, 5, 10, 20, and
32 unique fixed keys for five rounds each. The table shows total elapsed time
for all five rounds / average time per validated key. Divide total by five
for the mean batch duration. Each measurement reported peak PHP memory of
2,097,152 bytes.

| PHP | 1 entry (total / key avg) | 5 entries | 10 entries | 20 entries | 32 entries |
|---|---:|---:|---:|---:|---:|
| 8.0.30 | 0.715s / 0.142911s | 3.555s / 0.142219s | 7.085s / 0.141708s | 14.235s / 0.142345s | 22.713s / 0.141959s |
| 8.1.34 | 0.700s / 0.139926s | 3.515s / 0.140615s | 7.060s / 0.141194s | 14.112s / 0.141122s | 22.475s / 0.140469s |
| 8.2.36 | 0.708s / 0.141662s | 3.553s / 0.142129s | 7.107s / 0.142139s | 14.137s / 0.141373s | 22.668s / 0.141674s |
| 8.3.6 | 0.701s / 0.140242s | 3.504s / 0.140158s | 7.000s / 0.139997s | 13.980s / 0.139802s | 22.422s / 0.140138s |
| 8.4.28 | 0.702s / 0.140385s | 3.492s / 0.139675s | 6.953s / 0.139062s | 13.894s / 0.138940s | 22.246s / 0.139036s |
| 8.5.13 | 0.712s / 0.142473s | 3.520s / 0.140782s | 7.071s / 0.141421s | 14.084s / 0.140842s | 22.696s / 0.141848s |

The 32-entry batch takes approximately 4.45-4.54 seconds per pass on these
CLI builds. This is measured evidence, not an approved performance budget;
no caching was added. The expanded cold-process and repeated-in-process
measurements, including 2- and 3-entry sizes and source-derived operation
counts, are recorded in `CUSTOM-ED25519-PERFORMANCE-REVIEW.md`.

## Dependency-install failure diagnosis

The previous Native Sodium CI failure was a development lock-file constraint,
not a PHP source incompatibility, GitHub runner issue, or extension-install
failure. `composer.lock` selected `doctrine/instantiator` 2.2.0, which
requires PHP `^8.4`; PHPUnit 9.6 permits either `^1.5.0` or `^2`. The root
development requirements now constrain `doctrine/instantiator` to `^1.5`,
and the committed lock selects 1.5.0 (`php ^7.1 || ^8.0`). Production
`require` remains unchanged and no platform requirements were ignored.
Composer install completed under PHP 8.0.30; platform checks passed on all six
versions.

The Native Sodium workflow remains separate and explicitly requests the
actual `sodium` extension. Its no-Sodium subprocess test reports a skip when
that PHP build still loads Sodium under `php -n`; the skip does not fail the
separate custom-validator suite. No userland compatibility function is
counted as Native Sodium.

## Architecture, limits, and outstanding gates

- The maintainer has approved 64-bit PHP only: `PHP_INT_SIZE MUST equal 8.`
  PHP 32-bit environments are unsupported. The validator and field/point
  arithmetic APIs reject unsupported architecture before cryptographic
  calculations. Source bounds that fit signed 32-bit integers do not imply
  32-bit support. No 32-bit runtime was tested or is required.
- Input length is checked at 32 bytes before decoding; scalar length is fixed
  at 32 bytes. Multiplication is bounded by 32x32 byte loops, reduction by
  eight folds and four final subtractions, exponentiation by 64 nibbles, and
  subgroup multiplication by 253 bit iterations. Allocations therefore have
  fixed small upper bounds, independent of attacker-supplied length after
  validation.
- `validate()` catches `Throwable` and fails closed. Wrong lengths and 1,000
  deterministic 32-byte values do not escape exceptions. The reviewer should
  assess whether this broad catch obscures internal faults.
- Benchmarks are local CLI runs only. No FPM/Apache SAPI or independent
  cryptographic audit has been completed. The maintainer waived the external
  audit requirement and accepts the unaudited-validator risk. GitHub Actions run `47515256657`
  passed its six-version 64-bit matrix at the recorded source revision; it
  does not verify later worktree changes.
- The current host lists Apache `php_module`, but no HTTP request was used to
  exercise it. No PHP-FPM binary or WP-CLI was available. A temporary
  `cli-server` smoke probe could not connect over loopback and was removed;
  it produced no SAPI result. PHP 8.5.13 CLI did confirm native Sodium is
  loaded, both required functions are internal and from extension `sodium`,
  both key/signature size constants are 32/64, and
  `SODIUM_LIBRARY_VERSION=1.0.18`. This is CLI evidence only.
- ADR-003 and ADR-004 are **Accepted** by the maintainer. External audit and
  external Release Engineering verification are waived, not completed.
  Runtime/Trust Ring integration still requires separate implementation
  authorization.
- No Runtime/Trust Ring integration, Phase 3 packaging, signing, custom
  signature verification, or encryption was performed.

## Reviewer checklist

The separate `CUSTOM-ED25519-INDEPENDENT-REVIEW-CHECKLIST.md` preserves the
intended independent review scope. No reviewer was selected, the snapshot was
not delivered, and no external audit or findings exist. Internal mathematical
tests, independent affine-oracle comparisons, PHP compatibility tests,
regression tests, and source review remain the available evidence.
