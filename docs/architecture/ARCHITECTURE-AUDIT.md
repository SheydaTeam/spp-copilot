# Architecture Audit

## Scope and evidence

This audit examined the tracked repository and all phase prompts under `docs/`.
It is an evidence-based pre-specification audit, not an implementation audit.

## Repository findings

| Area | Finding | Severity | Impact |
|---|---|---|---|
| Mandatory specifications | Core specifications are present under `docs/` | Low | Architecture and acceptance contracts are available |
| Implementation | Phase 1 compiler foundation is in progress | High | Bytecode, package, and VM behavior do not yet exist |
| CI | A PHP 8.0-8.5 matrix workflow is present | Medium | The workflow has not yet been executed in this environment |
| Coding standards | Composer and PHPUnit configuration are present | Low | Static analysis and release gates remain to be added |
| CLI/build tooling | Phase 1 does not require the release CLI | Medium | CLI/build tooling is a later-phase deliverable |
| Documentation | Phase deliverables and proposed ADRs are present | Medium | Several ADRs remain proposed rather than approved |
| Git history | Repository began with uploaded prompt documents | Low | Implementation history now starts with Phase 1 |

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

Continue Phase 1 using the revised specification baseline. Keep unsupported
semantics out of the IR, run the PHP matrix, and treat proposed ADRs as
blocking decisions only when later implementation directly depends on them.
