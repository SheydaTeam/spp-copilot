# Architecture Audit

## Scope and evidence

This audit examined the tracked repository and all phase prompts under `docs/`.
It is an evidence-based pre-specification audit, not an implementation audit.

## Repository findings

| Area | Finding | Severity | Impact |
|---|---|---|---|
| Mandatory specifications | `docs/TRD.md`, `docs/BYTECODE-SPEC.md`, `docs/RUNTIME-SPEC.md`, and `docs/IMPLEMENTATION-PLAN.md` are absent | Critical | Architecture and acceptance contracts cannot be frozen |
| Implementation | No PHP source, tests, or build tooling is present | Critical | No implementation behavior can be verified |
| CI | No CI configuration or test runner is present | High | The PHP 8.0-8.5 matrix is not automated |
| Coding standards | No project coding-standard or Composer configuration is present | High | Style, static analysis, and dependency policy are undefined |
| CLI/build tooling | No build CLI is present | High | Phase 6 cannot be assessed or started |
| Documentation | Phase prompts exist, but approved ADRs and implementation status do not | High | Decisions and implementation progress are not controlled |
| Git history | Repository contains only uploaded prompt documents | Medium | No prior implementation or ADR history to preserve |

## Specification audit

### Missing decision areas

1. **SPB header and directory:** No binary layout or section offsets exist.
2. **Signing:** No canonical serialization or signature encoding exists.
3. **Ed25519:** Provider choice and PHP 8.0 compatibility are unresolved.
4. **Key distribution:** Public-key update and rotation policy is unresolved.
5. **Encryption:** MVP encryption and key delivery are unresolved and must remain disabled without an approved design.
6. **PHP subset:** No semantic contract exists.
7. **Native bridge:** Import descriptor format and symbol resolution are unresolved.
8. **Callbacks:** Identity, lifecycle, and removal semantics are unresolved.
9. **PHP compatibility:** Runtime parsing policy is described, but a test matrix and CI policy are not.
10. **Compiler dependencies:** Dependency constraints are unresolved.
11. **Runtime packaging:** Autoloading and distribution layout are unresolved.
12. **Diagnostics:** Source maps and diagnostic stability are unresolved.

### Cross-cutting findings

- The phase documents consistently prohibit `eval()`, generated PHP source execution, proprietary extensions, Composer requirements, and license workflows.
- Phase 3 requires encryption to stay disabled unless an approved key-management ADR proves it safe.
- No evidence is available to determine whether subsequent implementation phases can meet their acceptance criteria.
- No ambiguity should be resolved by guessing; all unresolved items are recorded as proposed ADRs.

## Existing implementation dependencies

No implementation dependencies were found. The repository does not contain a
dependency manifest.

## Conflicts and risks

- **Critical:** Starting Phase 1 without the missing core specifications would create incompatible contracts.
- **High:** Adding implementation without approved ADRs would risk changing the SPB format or VM semantics in future phases.
- **High:** PHP behavior differs across versions in syntax, weak typing, fibers, enums, and engine internals; no host/target matrix is yet defined.
- **Medium:** The lack of CI prevents repeatable verification of PHP 8.0 through 8.5.

## Recommendation

Do not start implementation. Restore or add the four mandatory specifications,
review the proposed ADRs, approve the subset contract, and establish the test
and CI baseline. Then update `docs/IMPLEMENTATION-STATUS.md` before Phase 1.
