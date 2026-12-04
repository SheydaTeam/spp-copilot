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
3. **Ed25519:** Native PHP Sodium is the maintainer-selected sole Runtime
   provider. PHP 8.0-8.5 execution evidence, strict key validation, and
   actual-SAPI deployment checks remain unresolved.
4. **Key distribution:** Public-key update and rotation policy is unresolved.
5. **Encryption:** MVP encryption and key delivery are unresolved and must remain disabled without an approved design.
6. **PHP subset:** No semantic contract exists.
7. **Native bridge:** Import descriptor format and symbol resolution are unresolved.
8. **Callbacks:** Identity, lifecycle, and removal semantics are unresolved.
9. **PHP compatibility:** Runtime parsing policy is described, but a test matrix and CI policy are not.
10. **Compiler dependencies:** Dependency constraints are unresolved.
11. **Runtime packaging:** Autoloading and distribution layout are unresolved.
12. **Diagnostics:** Source maps and diagnostic stability are unresolved.
13. **Scalar typing:** `strict_types` is optional; weak and strict call-site
    modes must be preserved across VM, native, callback, and cross-file boundaries.
14. **Complete coverage:** Each PHP source file is atomic; partial protection
    and source fallbacks are prohibited.

### Cross-cutting findings

- The phase documents consistently prohibit `eval()`, generated PHP source execution, proprietary extensions, Composer requirements, and license workflows.
- Phase 3 requires encryption to stay disabled unless an approved key-management ADR proves it safe.
- Protected execution requires native PHP Sodium; no cryptographic fallback
  is permitted. The actual website SAPI must be tested.
- No evidence is available to determine whether subsequent implementation phases can meet their acceptance criteria.
- No ambiguity should be resolved by guessing; all unresolved items are recorded as proposed ADRs.
- Weak-mode source files are valid without `declare(strict_types=1)`.
- Updated TRD requirements prohibit mixed protected/unprotected output,
  executable plaintext fallbacks, copied source bodies, and partial-file
  publication.

## Existing implementation dependencies

Compiler dependencies are present as build-only dependencies:
`nikic/php-parser` and PHPUnit via Composer. Customer Runtime dependencies
remain outside this repository and no implementation was added for the later
Runtime or package phases.

## Conflicts and risks

- **High:** Several ADRs remain proposed and must be approved before format or
  VM implementation would depend on their decisions.
- **High:** Weak/strict scalar behavior requires call-site and cross-file
  semantics that are not implemented by the VM yet.
- **Medium:** The PHP 8.0-8.5 matrix workflow exists but has not executed locally.
- **Medium:** Atomic whole-file and bootstrap inspection tests are not complete
  until package/build phases exist.

## Recommendation

Continue Phase 1 using the revised specification baseline. Keep unsupported
semantics out of the IR, run the PHP matrix, and treat proposed ADRs as
blocking decisions only when later implementation directly depends on them.
