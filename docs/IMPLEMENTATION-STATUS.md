# Implementation Status

## Current phase

**Phase 2 — IR Validation, Bytecode Generator & Disassembler**

Status: **IN_PROGRESS**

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

## Pending

- Run the updated worktree through the PHP 8.0-8.5 GitHub Actions matrix.
  Earlier passing runs `47345448237` and `47346874289` predate the current
  Phase 2 implementation and do not validate these changes.
- Expand call-site typing metadata and VM semantics in later phases.
- Expand AST coverage only as exact semantics are approved.
- Review remaining ADRs before the phases that depend on them.

## Approved decisions

Fixed constraints stated in the phase prompts and mandatory specifications include:

- PHP customer support 8.0-8.5.
- Pure-PHP runtime.
- No proprietary extension or binary loader.
- No Composer or shell requirement on customer hosting.
- Local protected execution.
- SPB bytecode format.
- No `eval()` or generated-source VM execution.
- Licensing remains outside SPP.
- Package signature authenticates/integrates package integrity.

These constraints are supplemented by the four core specifications and
accepted `ADR-013-BYTECODE-PROFILE.md`.

## Unresolved issues

- SPB header/directory details beyond the revised specifications.
- Canonical signing implementation and key rotation.
- Ed25519 provider review.
- Encryption/key delivery remains disabled for MVP.
- Native import descriptors and callbacks remain future-phase work.
- PHP subset runtime semantics need differential VM validation.

## Risks

- **High:** The current bytecode changes have not yet run on the full PHP
  8.0-8.5 CI matrix; only PHP 8.3 and 8.5 are locally available.
- **High:** Trait, closure, interface, enum, and dynamic semantics remain deferred.
- **Medium:** Differential native-PHP fixtures are not yet complete.
- **Medium:** Phase 2 bytecode is an in-memory inspection artifact only; it is
  not serialized or executed.

## Tested PHP versions

Current worktree: PHP 8.5.13 and 8.3, each 50 tests / 103 assertions passing.
Earlier worktree: GitHub Actions runs `47345448237` and `47346874289` passed
PHP 8.0, 8.1, 8.2, 8.3, 8.4, and 8.5; these are not evidence for the current
Phase 2 changes.

## Next action

1. Run the current changes through the PHP 8.0-8.5 compatibility matrix.
2. Resolve any version-specific failures and rerun the matrix.
3. Record the current matrix evidence, then stop before SPB container or VM
   execution implementation.
