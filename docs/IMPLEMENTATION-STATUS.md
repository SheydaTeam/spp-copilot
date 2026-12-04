# Implementation Status

## Current phase

**Phase 3 — SPB Container, Package Validation & Digital Signatures**

Status: **BLOCKED — ADR-003 evidence, ADR-004/014 approval, and implementation authorization**

## ADR approval status

| ADR | Status | Phase 3 decision/gate |
|---|---|---|
| ADR-001 — SPB Header | **Accepted** (outer-container layout only) | Accepted; does not authorize implementation |
| ADR-002 — Canonical Signing | **Accepted** by maintainer on 2026-12-04 | Transcript includes the complete `SIGN` entry and its first 18 payload bytes; excludes only the 64-byte signature |
| ADR-003 — Ed25519 Provider | **Proposed** | Blocking: Native Sodium PHP 8.0-8.5/SAPI matrix, strict-key vectors, Runtime preflight evidence, performance measurements, and explicit approval |
| ADR-004 — Public-Key Distribution and Rotation | **Proposed** | Blocking: Native Sodium strict-key validation evidence, Release Engineering ratification of Runtime/key-custody procedures, and implementation-facing ring/rotation tests |
| ADR-005 — Encryption and Key Management | **Proposed; encryption disabled for MVP** | Not blocking while encryption remains disabled and encryption fields are rejected |
| ADR-006 through ADR-012 | **Proposed** | Not identified as Phase 3 package-format gates |
| ADR-013 — Initial Bytecode Profile | **Accepted** | Accepted prerequisite |
| ADR-014 — SPB META Schema | **Proposed; revisions requested** | Blocking: three-component format/PHP versions and deterministic compiler build ID require final review and approval |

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
  The workflow has not yet run. On local PHP 8.5.13 CLI/libsodium 1.0.18,
  the evidence suite passes its RFC 8032, malformed-input, maximum-length
  transcript, and listed strict-key vectors (13 tests, 280 assertions); its
  no-Sodium subprocess test is skipped because this PHP build still loads
  Sodium with `php -n`.
- Confirmed from PHP extension sources that PHP 8.0-8.5 do not expose
  `sodium_crypto_core_ed25519_is_valid_point()`. The native conversion API
  `sodium_crypto_sign_ed25519_pk_to_curve25519()` is only a candidate strict
  key-validation gate: local vector success does not establish the complete
  ADR-004 contract across PHP versions or customer SAPIs.
- A local PHP 8.5.13 / libsodium 1.0.18 CLI microbenchmark of the 2,123-byte
  transcript is recorded in `docs/architecture/NATIVE-SODIUM-VALIDATION-EVIDENCE.md`.
  It is not a Runtime or full-request benchmark and does not complete the
  supported-version matrix.
- The Native Sodium test harness does not install WordPress or a Runtime;
  WordPress interoperability and production preflight/bytecode gating remain
  untested.

## Pending

- Execute the Native Sodium workflow for PHP 8.0-8.5 and test the actual
  supported website/installer SAPIs. PHP 8.0-8.4 and all web-SAPI execution
  remain unverified; PHP 8.5 evidence is local CLI only.
- Resolve whether the native conversion API independently satisfies every
  ADR-004 validation condition, including mixed-order/subgroup behavior, then
  close the strict public-key matrix, Runtime-path evidence, and performance
  requirements before seeking explicit ADR-003 approval.
- Review the revised ADR-004, resolve its remaining provider and release
  engineering dependencies, and explicitly approve the trust-ring policy.
- Obtain Release Engineering review and ratification of
  `docs/RELEASE-ENGINEERING-KEYS-AND-RUNTIME-UPDATES.md`, including the
  product-specific roles, channels, verification utility, and support dates.
- Obtain explicit maintainer acceptance of the residual risk of proceeding
  without an independent cryptographic audit, and project-owner/license
  compatibility sign-off. Neither sign-off is recorded.
- Complete provider- and Runtime-facing tests for strict public-key
  validation, ring parsing/order enforcement, and actual rotation behavior
  only after their implementation is explicitly authorized.
- Review the revised ADR-014's three-component version fields and deterministic
  compiler build-ID manifest, then explicitly approve the schema.
- Keep package implementation paused until ADR-003, ADR-004, ADR-014, and all
  other required dependent format decisions are approved and implementation
  is explicitly authorized. Encryption remains disabled.
- Expand call-site typing metadata and VM semantics in later phases.
- Expand AST coverage only as exact semantics are approved.

## Approved decisions

Fixed constraints stated in the phase prompts and mandatory specifications include:

- PHP customer support 8.0-8.5.
- PHP Runtime and VM.
- No proprietary extension or binary loader.
- No Composer or shell requirement on customer hosting.
- Local protected execution.
- SPB bytecode format.
- No `eval()` or generated-source VM execution.
- Licensing remains outside SPP.
- Package signature authenticates/integrates package integrity.

These constraints are supplemented by the four core specifications and
accepted ADR-001, ADR-002, and ADR-013. ADR-003, ADR-004, ADR-005, and ADR-014
remain **Proposed**; their recommendations are not accepted implementation
contracts. ADR-002 approval does not authorize implementation.

## Current maintainer-selected direction (not ADR acceptance)

- Native PHP Sodium is the only permitted Runtime Ed25519 verification
  backend. The extension is required in the actual customer SAPI; there is no
  Composer, WordPress compatibility, Pure-PHP, OpenSSL, FFI, or custom
  cryptographic fallback. This direction does not make ADR-003 or ADR-004
  Accepted and does not authorize implementation.

## Unresolved issues

- ADR-003 selects Native PHP Sodium as the only permitted Runtime backend.
  The PHP 8.0-8.5/SAPI matrix, strict-validation capability, production
  preflight behavior, WordPress interoperability, and approved product
  performance evidence remain outstanding. Local PHP 8.5 CLI evidence does
  not close these gates. The proposed libsodium floor is 1.0.18; no claim is
  made that this version has been verified across deployment builds.
  `sodium_compat` and all fallback backends are rejected and are not Runtime
  dependencies.
- ADR-004 remains unapproved pending review of record ordering, strict key
  validation, Runtime release authenticity, key generation/custody and
  recovery, compatibility at key cutover, release communications, and
  rotation test vectors.
- ADR-014 remains unapproved pending review of three-component version fields,
  numeric bounds, and the canonical compiler build manifest/identifier.
- Encryption is disabled for MVP. Do not define or enable encryption fields
  without a separate approved decision.
- Native import descriptors and callbacks remain future-phase work.
- PHP subset runtime semantics need differential VM validation.

## Risks

- **High:** Package code must not start until the crypto-provider,
  key-rotation, and revised metadata-schema decisions are approved and
  implementation is explicitly authorized. ADR-002 is accepted.
- **High:** Trait, closure, interface, enum, and dynamic semantics remain deferred.
- **Medium:** Differential native-PHP fixtures are not yet complete.
- **Medium:** Phase 2 bytecode is an in-memory inspection artifact only; it is
  not serialized or executed.

## Tested PHP versions

Phase 2 commit `9d9b4b9`: GitHub Actions run `47349832593` passed PHP 8.0,
8.1, 8.2, 8.3, 8.4, and 8.5. Local PHP 8.5.13 and PHP 8.3 each passed 50
tests / 103 assertions.

## Next action

1. Complete ADR-003's outstanding evidence and obtain explicit approval.
2. Review and approve revised ADR-004 after its remaining dependencies close.
3. Review and approve revised ADR-014.
4. Begin Phase 3 package implementation only after explicit authorization.
5. Stop before VM execution.
