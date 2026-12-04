# Implementation Status

## Current phase

**Phase 1 — PHP Subset Analyzer & Compiler Foundation**

Status: **IN_PROGRESS (regression fix pending matrix rerun)**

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

## Pending

- CI matrix passed on PHP 8.0, 8.1, 8.2, 8.3, 8.4, and 8.5.
- Re-run matrix after the latest unsupported-statement analyzer change.
- Expand call-site typing metadata and VM semantics in later phases.
- Expand AST coverage only as exact semantics are approved.
- Approve or revise ADR decisions before later phases.
- Implement bytecode generation only in Phase 2.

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

These constraints are not substitutes for the missing specifications.

## Unresolved issues

- SPB header/directory details beyond the revised specifications.
- Canonical signing implementation and key rotation.
- Ed25519 provider review.
- Encryption/key delivery remains disabled for MVP.
- Native import descriptors and callbacks remain future-phase work.
- PHP subset runtime semantics need differential VM validation.

## Risks

- **High:** The PHP 8.0-8.5 CI matrix has not executed yet.
- **High:** Trait, closure, interface, enum, and dynamic semantics remain deferred.
- **Medium:** Differential native-PHP fixtures are not yet complete.

## Tested PHP versions

Local: PHP 8.5.13, compiler suite passes.
GitHub Actions run `47345448237`: PHP 8.0, 8.1, 8.2, 8.3, 8.4, and 8.5 all pass.

## Phase 2 readiness

Phase 2 has been requested but cannot emit bytecode yet. `BYTECODE-SPEC.md`
references a nonexistent bytecode-profile ADR and contains only conceptual
opcodes. Proposed `ADR-013-BYTECODE-PROFILE.md` defines a narrow profile and is
pending maintainer approval. Do not implement opcode generation, operand
encoding, or verifier behavior from this proposal until approved.

## Next action

1. Re-run the PHP 8.0-8.5 CI matrix after the analyzer regression fix.
2. Approve or revise ADR-013.
3. Resume Phase 2 only after both gates pass.
