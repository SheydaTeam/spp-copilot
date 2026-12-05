# Implementation Status

## Current phase

**Phase 3 — SPB Container, Package Validation & Digital Signatures**

Status: **IN_PROGRESS — SPB container, META, signing, package API, and native-Sodium boundary**

Phase 3 implementation has started after maintainer authorization. It does not
integrate Runtime trust, the custom public-key validator, VM execution, or
encryption.

## Phase 3 implementation checkpoint

- Implemented ADR-001 container parsing and canonical serialization.
- Implemented ADR-014 META parsing, TLV validation, CBM validation, and
  compiler-build-ID helpers.
- Implemented ADR-002 transcript construction and exact 82-byte SIGN envelope.
- Implemented Builder, bounded Reader, PackageInspector, and read-only CLI.
- Implemented native-Sodium preflight and detached-signature verification
  boundary. Verification results do not establish package trust or key trust.
- No VM, Runtime trust ring, custom public-key validator integration, or
  encryption implementation was added.

## Current verified evidence — 2026-12-05

The current source revision is `66bf7e710bde4b38343425170e6c4425cd767e73`
(`main`). The latest Custom Ed25519, Native Sodium Evidence, and Compiler
Compatibility push workflows all passed at that exact commit:

| Workflow | Run | PHP matrix result | Additional evidence |
|---|---|---|---|
| [Custom Ed25519 Compatibility](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856) | `47519589856` | PHP 8.0–8.5 all passed; Linux x86_64 CLI; `PHP_INT_SIZE=8`; 12 tests / 1,148 assertions per version; no failures or skips | 190 field comparisons, 32 deterministic-key classifications, and 326 scalar states for each of 11 traces per version |
| [Native Sodium Evidence](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850) | `47519589850` | PHP 8.0–8.5 all passed; Linux x86_64 CLI; `PHP_INT_SIZE=8`; Native Sodium loaded; libsodium 1.0.18; 13 tests / 282 assertions per version; one no-Sodium subprocess skip | C regression jobs passed for libsodium 1.0.18-FINAL, 1.0.20-FINAL, 1.0.21-FINAL, and 1.0.22 |
| [Compiler Compatibility](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589860) | `47519589860` | PHP 8.0–8.5 all passed; 50 tests / 103 assertions per version | The workflow does not record `PHP_INT_SIZE` or runner architecture as explicit artifacts |

The custom-validator benchmark artifacts measured 0.161–0.353 seconds per
key for 32-key batches, or 5.158–11.288 seconds per 32-key pass, with
2,097,152 bytes peak PHP memory. These are CI CLI measurements, not website
request measurements or an approved performance budget. No PHP-FPM, Apache
request, or WordPress SAPI workflow exists; those environments remain
`NOT RUN`.

Current validator status: `CUSTOM_VALIDATOR_IMPLEMENTED_TESTS_PASS`. This
means the defined tests and six-version compatibility matrix passed. The
maintainer waived the independent external cryptographic audit under status
`EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER` and accepts the risk of using the
unaudited implementation. No independent audit was performed and there are
no external findings. Internal mathematical tests, independent affine-oracle
comparisons, PHP compatibility tests, regression tests, and source review
remain the available evidence. The validator remains isolated and is not
integrated into Runtime or Trust Ring.

The maintainer ratified the Release Engineering policy on 2026-12-05 under
`MAINTAINER_RATIFIED_EXTERNAL_VERIFICATION_WAIVED`. External operational
verification is waived and its risk is accepted. Product-specific operational
values are maintained in restricted operational systems. No HSM provisioning,
backup restoration, release exercise, customer update procedure, or external
verification is claimed as executed.

The Phase 3 specification suite passed locally on PHP 8.5.13 CLI: 3 tests /
18 assertions. This is specification evidence only, not Phase 3
implementation or authorization.

## Historical progress log

The progress entries below preserve their recorded historical context.
Statements that a workflow had not run, or that a prior run failed, are
superseded by the current verified evidence above; they do not describe the
current workflow state.

## ADR approval status

| ADR | Status | Phase 3 decision/gate |
|---|---|---|
| ADR-001 — SPB Header | **Accepted** (outer-container layout only) | Accepted; does not authorize implementation |
| ADR-002 — Canonical Signing | **Accepted** by maintainer on 2026-12-04 | Transcript includes the complete `SIGN` entry and its first 18 payload bytes; excludes only the 64-byte signature |
| ADR-003 — Ed25519 Provider | **Accepted** by maintainer on 2026-12-05 | Native PHP Sodium is the sole detached-signature provider; custom SPP validator is the separate strict public-key validation component. Unrun SAPI/Runtime checks remain unverified and are not represented as passed |
| ADR-004 — Public-Key Distribution and Rotation | **Accepted** by maintainer on 2026-12-05 | Strict key-validation contract, key IDs, trust-ring policy, rotation, compromise response, offline and rollback limitations accepted; implementation-facing Runtime tests remain future implementation work |
| ADR-005 — Encryption and Key Management | **Proposed; encryption disabled for MVP** | Not blocking while encryption remains disabled and encryption fields are rejected |
| ADR-006 through ADR-012 | **Proposed** | Not identified as Phase 3 package-format gates |
| ADR-013 — Initial Bytecode Profile | **Accepted** | Accepted prerequisite |
| ADR-014 — SPB META Schema | **Accepted** by maintainer on 2026-12-05 | Complete revised specification accepted, including corrected CBM and 148-byte META fixtures; does not authorize implementation |

ADR-003/004/014 acceptance does not authorize implementation. No required
Phase 3 architecture ADR approval remains open; separate maintainer
implementation authorization is still required.

## Completed

- Reviewed all mandatory specifications and Phase 0 deliverables.
- Audited repository structure and tooling.
- Created proposed ADR set for review.
- Added nikic/PHP-Parser and PHPUnit build dependencies.
- Implemented source loading, structured diagnostics, feature registry,
  recursive compatibility analysis, parser-independent IR, AST transformation,
  IR validation, and compiler orchestration.
- Added the PHP 8.0-8.5 compatibility CI matrix.
- Added compiler documentation and focused unit tests.
- Re-ran Phase 1 after the strict_typing policy update.
- Added source-unit typing-mode classification for weak and strict PHP semantics.
- Added weak/strict native PHP differential fixtures.
- Removed PHP 8.1 `readonly` modifier syntax from compiler implementation after
  PHP 8.0 CI exposed it as a parser incompatibility.
- GitHub Actions compiler matrix run `47345448237` passed PHP 8.0, 8.1, 8.2,
  8.3, 8.4, and 8.5.
- Added a regression test showing unsupported top-level statements were
  silently dropped; analyzer now rejects statements without explicit lowering.
- GitHub Actions matrix run `47346874289` passed all compiler tests on PHP
  8.0-8.5 after the unsupported-statement fix.
- Maintainer approved `ADR-013-BYTECODE-PROFILE.md` on 2026-12-04.
- Implemented the profile 1.0 opcode registry, canonical ULEB128 codec,
  constant/symbol pools, assembler, branch-label resolution, and decoder.
- Added function/class descriptor models and narrow code generation for
  scalar/null values, locals, approved binary operators, internal function
  calls, conditional branches, returns, and throws.
- Added bytecode verification for descriptor and pool references, operand
  values, branch boundaries, source maps, stack heights, and reachable code;
  added a deterministic developer disassembler.
- Hardened PHP function-name resolution for fully-qualified, namespace-relative,
  imported, and ordinary calls; unsupported calls remain explicit errors.
- Corrected feature-registry claims to distinguish IR representation from
  executable profile 1.0 support.
- Added Phase 2 opcode, operand, stack-effect, and verifier documentation.
- Local compiler suite passes on PHP 8.5.13 and PHP 8.3: 50 tests, 103
  assertions on each version.
- GitHub Actions Custom Ed25519 run `47515256657` passed all PHP 8.0,
  8.1, 8.2, 8.3, 8.4, and 8.5 matrix jobs at source revision
  `ff40af1669523c43b76c561d1e2433e89a2bab36`. Every job passed the custom
  PHPUnit suite, independent affine oracle, and benchmark steps and uploaded
  per-version evidence. This closes the PHP compatibility execution gate for
  the arithmetic-only validator.
- PHP syntax lint passed for all compiler source and test files.
- GitHub Actions run `47349832593` passed the compiler matrix on PHP 8.0,
  8.1, 8.2, 8.3, 8.4, and 8.5 for commit `9d9b4b9`.
- Updated ADR-001 with the supplied SPB 1.0 header, directory,
  ordering, padding, and bounds baseline; no package code was started.
- Resolved the ADR-001 header-width mismatch by increasing the reserved field
  to 20 bytes. The maintainer accepted ADR-001 on 2026-12-04 for the
  outer-container layout only.
- Maintainer approved ADR-002's canonical signing transcript, including the
  complete `SIGN` directory entry and its first 18 payload bytes, with only
  the 64-byte signature excluded.
- The maintainer approved an earlier ADR-014 schema revision, then requested
  three-component version fields and deterministic compiler build-ID
  derivation before final approval of the revised schema.
- Revised proposed ADR-004 per maintainer feedback to specify sorted key
  records, strict Ed25519 public-key validation requirements, explicit
  runtime-version compatibility/cutover policy, Runtime release
  authentication, and key custody. ADR-004 remains unapproved.
- Added isolated executable ADR-004 contract checks for the supplied RFC 8032
  key-ID vectors, raw key-ID ordering, and the complete rotation compatibility
  matrix. These tests do not invoke a selected provider or Runtime code.
- Added a Release Engineering runbook draft for key custody and authenticated
  online/offline Runtime updates. It remains unratified and does not close
  ADR-004's organizational dependency.
- The maintainer selected native PHP Sodium as the sole Runtime Ed25519
  verification backend. ADR-003/004 remain Proposed; no Runtime or package
  cryptographic code was implemented.
- Local PHP 8.5.13 CLI with native Sodium/libsodium 1.0.18 accepted RFC 8032
  test vector 1, rejected a modified message/signature, accepted the two
  supplied valid public-key vectors through the native conversion validation
  path, and rejected the ADR-004 invalid vectors. This is partial local
  evidence only, not PHP 8.0-8.5 or web-SAPI matrix evidence.
- PHP php-src branch inspection confirmed both required native API wrappers
  are present in PHP 8.0-8.5 source. This does not substitute for execution
  tests against each actual extension build.
- Added a Native Sodium evidence PHPUnit suite and a PHP 8.0-8.5 CI workflow.
  The local Native Sodium suite passes 13 tests / 282 assertions with one
  accurately reported no-Sodium subprocess skip on PHP 8.0.30, 8.1.34,
  8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI. The previous Actions run
  `47429039053` failed because the lock selected `doctrine/instantiator`
  2.2.0 (`php ^8.4`) on PHP 8.0-8.3 and required a no-Sodium subprocess on
  PHP 8.4-8.5 builds that load Sodium under `php -n`. The development-only
  constraint now pins Instantiator `^1.5` (lock: 1.5.0), and that no-Sodium
  condition is now a skip. The production Runtime dependency model and
  Native Sodium extension requirement are unchanged. The updated Actions
  workflow has not yet been rerun remotely.
- Confirmed from PHP extension sources that PHP 8.0-8.5 do not expose
  `sodium_crypto_core_ed25519_is_valid_point()`. The native conversion API
  `sodium_crypto_sign_ed25519_pk_to_curve25519()` is only a candidate strict
  key-validation gate: local vector success does not establish the complete
  ADR-004 contract across PHP versions or customer SAPIs.
- The compiler suite passed 50 tests / 103 assertions and the Phase 3
  specification suite passed 3 tests / 18 assertions on each local PHP
  8.0-8.5 CLI build. PHP 8.1-8.4 emitted existing implicit float-to-int
  deprecation notices from weak/strict semantics fixtures; there were no
  test failures.
- A local PHP 8.5.13 / libsodium 1.0.18 CLI microbenchmark of the 2,123-byte
  transcript is recorded in `docs/architecture/NATIVE-SODIUM-VALIDATION-EVIDENCE.md`.
  It is not a Runtime or full-request benchmark and does not complete the
  supported-version matrix.
- Source inspection of libsodium 1.0.20-FINAL, 1.0.21-FINAL, and 1.0.22
  found that conversion still uses `ge25519_mul_l()` and the Y/Z identity
  predicate; 1.0.21 is not the complete fix. Static C probes rejected the
  upstream `090000...0000` regression in 1.0.20, 1.0.21, and 1.0.22. PHP
  8.5.13/libsodium 1.0.18 also rejected it. Master source has a later
  Divide-and-Pair subgroup implementation not present in 1.0.22.
- Added an isolated custom Ed25519 public-key validator and diagnosed its
  deterministic prime-order key failure. `Ed25519Field::subtract()` trimmed
  a high zero byte on underflow, causing the next multiplication to treat the
  value as zero. The underflow result now restores its 32-byte width.
- The isolated validator's Sodium-generated deterministic inputs are now
  checked-in public-key fixtures, preserving the original index-6 seed/key.
  The custom suite passes 12 tests / 1,148 assertions on local PHP
  8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI. The independent
  affine oracle passes 190 field cases, classifies all 32 deterministic keys,
  and matches 326 scalar states for each of the failing fixture, two RFC
  vectors, seven mixed-order points, and the base point on every version.
  All six environments are Linux x86_64 CLI with `PHP_INT_SIZE=8`. The
  dedicated custom-validator Actions workflow has not yet run; no workflow
  URL or uploaded CI artifact exists. `gh workflow list` reports no
  custom-validator workflow on GitHub `main`; dispatch returned HTTP 404
  because `.github/workflows/custom-ed25519-compatibility.yml` exists only in
  this uncommitted worktree. No remote run is claimed.
- The custom validator benchmark passed on the same six builds. Per-key
  average was 0.139-0.142 seconds, 32 entries required about 4.45-4.54
  seconds per batch, and peak PHP memory was 2,097,152 bytes. These are local
  CLI measurements, not an approved performance budget. An expanded
  cold/repeated benchmark on all six builds measured 32-key cold batches at
  4.438-4.537 seconds and repeated batches at 4.425-4.664 seconds per pass;
  peak PHP memory remained 2,097,152 bytes. This is a material risk, not a
  WordPress request measurement. See
  `docs/architecture/CUSTOM-ED25519-PERFORMANCE-REVIEW.md`.
- The maintainer approved 64-bit PHP only on 2026-12-05:
  `PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.
  The validator retains its explicit rejection, and field/point arithmetic
  rejects unsupported architecture before cryptographic calculations.
  Source bounds within signed 32-bit integers do not imply 32-bit support.
  No independent cryptographic audit has occurred. Status:
  `CUSTOM_VALIDATOR_IMPLEMENTED_TESTS_PASS`. This means the required local
  arithmetic suite and PHP 8.0-8.5 remote compatibility matrix passed; it does
  not mean independently audited or production-approved. PHP-FPM, Apache
  request execution, and WordPress interoperability remain unverified. The
  component is not integrated into Runtime or trust rings. See
  `docs/architecture/CUSTOM-ED25519-INDEPENDENT-REVIEW-PACKAGE.md` and
  `docs/architecture/CUSTOM-ED25519-SCALAR-MULTIPLICATION-INVESTIGATION.md`.
- Added architecture-decision and SAPI verification plans. The maintainer
  approved the 64-bit-only product requirement on 2026-12-05; no 32-bit
  compatibility implementation is planned. The local host lists Apache
  `php_module`, but no request-level Apache, PHP-FPM, or WordPress test was
  executed. No PHP-FPM executable or WP-CLI was available. Native Sodium
  identity was verified in PHP 8.5 CLI only.
- Current PHP 8.5.13 CLI rerun passed the custom suite (12 tests / 1,148
  assertions), 190 independent field cases and affine/scalar comparisons,
  Native Sodium (13 / 282, one skip), compiler (50 / 103), and Phase 3
  specification (3 / 18). The historical six-version local custom matrix is
  unchanged. The loopback PHP built-in-server probe could not connect and is
  not reported as SAPI evidence.
- This revision's local verification passed on PHP 8.3.37 and 8.5.13, both
  Linux x86_64 CLI with `PHP_INT_SIZE=8`: custom validator 12 tests / 1,148
  assertions; independent oracle 190 field comparisons, 32 deterministic
  classifications, and 326 scalar states for each of 11 selected traces;
  Native Sodium 13 tests / 282 assertions with one existing skip; compiler
  50 tests / 103 assertions; Phase 3 specification 3 tests / 18 assertions.
  PHP 8.0, 8.1, 8.2, and 8.4 are not installed locally. The architecture and
  workflow changes have not run in remote CI. No web-SAPI tests were run.
- The inspected base commit is `9dc733cc3540bff7b51fe7468dcf078f2ab4fd19`
  on `main`; the worktree remains dirty. The previous review manifest matches
  its recorded SHA-256 but does not cover design documents or constitute an
  immutable Git revision. A separate exact-scope source/design snapshot is
  listed in `docs/architecture/CUSTOM-ED25519-AUDIT-SHA256SUMS`; its digest is
  recorded in the independent review package.
- The Native Sodium test harness does not install WordPress or a Runtime;
  WordPress interoperability and production preflight/bytecode gating remain
  untested.

## Pending

- Keep Runtime/Trust Ring integration and Phase 3 implementation paused until
  separate implementation authorization is given.
- Actual PHP-FPM, Apache, and WordPress SAPI evidence remains unverified
  where not executed. Do not describe CLI results as web-SAPI results.
- Implement future Runtime preflight and ring/parser integration only after
  separate authorization. No such Runtime or Trust Ring implementation is
  authorized here.
- External independent cryptographic audit is waived by the maintainer; it
  was not performed. External Release Engineering verification is also
  waived; do not claim operational exercises were executed.
- Encryption remains disabled.
- Expand call-site typing metadata and VM semantics in later phases.
- Expand AST coverage only as exact semantics are approved.

## Approved decisions

Fixed constraints stated in the phase prompts and mandatory specifications include:

- PHP customer support 8.0-8.5.
- PHP 64-bit only: `PHP_INT_SIZE MUST equal 8.` PHP 32-bit environments are
  unsupported; no 32-bit compatibility implementation is planned.
- PHP Runtime and VM.
- No proprietary extension or binary loader.
- No Composer or shell requirement on customer hosting.
- Local protected execution.
- SPB bytecode format.
- No `eval()` or generated-source VM execution.
- Licensing remains outside SPP.
- Package signature authenticates/integrates package integrity.

These constraints are supplemented by the core specifications and accepted
ADR-001, ADR-002, ADR-003, ADR-004, ADR-013, and ADR-014. ADR-005 remains
Proposed while encryption is disabled. Acceptance of these ADRs does not
authorize implementation.

## Current accepted crypto architecture

- Native PHP Sodium is the sole detached Ed25519 signature-verification
  provider. The custom SPP validator is the separate strict public-key
  validation component. `sodium_compat`, Pure-PHP signature verification,
  OpenSSL, FFI, and other providers are prohibited.
- PHP 8.0–8.5, 64-bit only; `PHP_INT_SIZE MUST equal 8.` PHP 32-bit is
  unsupported.
- The maintainer accepts the risk that the custom validator has not received
  an independent external audit. The audit was waived, not completed.
- The maintainer ratified the Release Engineering policy and accepts the risk
  of proceeding without external operational verification. This does not
  claim unexecuted operational work passed.
- This accepted architecture does not authorize Runtime integration or Phase
  3 implementation.

## Unresolved issues

- ADR-003 and ADR-004 are Accepted. Runtime/preflight behavior,
  website/installer SAPI evidence, WordPress interoperability, and
  integration-facing ring/rotation tests remain unimplemented or unverified;
  they are not represented as passed.
- ADR-014 is Accepted. Its specified version fields, canonical compiler build
  manifest, deterministic compiler build ID, and golden fixtures are approved.
- Encryption is disabled for MVP. Do not define or enable encryption fields
  without a separate approved decision.
- Native import descriptors and callbacks remain future-phase work.
- PHP subset runtime semantics need differential VM validation.

## Risks

- **High:** Package code must not start until separately authorized.
  ADR-002, ADR-003, ADR-004, and ADR-014 are accepted; readiness alone does
  not authorize implementation.
- **High:** Trait, closure, interface, enum, and dynamic semantics remain deferred.
- **Medium:** Differential native-PHP fixtures are not yet complete.
- **Medium:** Phase 2 bytecode is an in-memory inspection artifact only; it is
  not serialized or executed.

## Tested PHP versions

Phase 2 commit `9d9b4b9`: GitHub Actions run `47349832593` passed PHP 8.0,
8.1, 8.2, 8.3, 8.4, and 8.5. Local PHP 8.5.13 and PHP 8.3 each passed 50
tests / 103 assertions.

## Next action

1. Await separate explicit authorization before beginning Phase 3 package
   implementation.
2. Keep the validator isolated until separately authorized.
