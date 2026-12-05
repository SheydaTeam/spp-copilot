# SPP — Phase 6: PHP Compatibility Matrix Completion & Verification

The Phase 6 revision has been implemented, but its readiness status is currently `BLOCKED` because the revised PHP compatibility matrix is incomplete.

Your task is to complete the missing compatibility checks, fix any genuine compatibility defects, and provide verifiable evidence that Phase 6 works across the required PHP versions.

Do not start Phase 8.
Do not start the WordPress End-to-End PoC yet.
Do not redesign the architecture.

## 1. Review the Current Implementation

Before making changes, inspect:

- `docs/TRD.md`
- `docs/BYTECODE-SPEC.md`
- `docs/RUNTIME-SPEC.md`
- all approved ADRs;
- `docs/build/PROTECTED-PHP-ARTIFACT.md`
- `docs/build/BUILD-API.md`
- `docs/runtime/PROTECTED-ARTIFACT-LOADER.md`
- `docs/IMPLEMENTATION-STATUS.md`
- `.github/workflows/protected-artifacts.yml`

Inspect the actual implementation and existing test suites.

Confirm which checks have already passed and which remain incomplete.

Do not assume that a successful workflow configuration means its jobs have actually executed.

## 2. Required PHP Compatibility Matrix

The required versions are:

- PHP 8.0
- PHP 8.1
- PHP 8.2
- PHP 8.3
- PHP 8.4
- PHP 8.5

All six versions are supported on 64-bit PHP only.
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. Each
compatibility job must assert this condition and fail as an unsupported test
environment if it is not met; do not skip cryptographic tests.

The expected coverage is:

| Component | Required versions |
|---|---|
| Compiler / Build API | 8.2, 8.3, 8.4, 8.5 |
| Runtime / Artifact Loader | 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 |
| Generated Bootstrap | 8.0–8.5 |
| SPB verification and execution | 8.0–8.5 |

PHP 8.0 and 8.1 do not necessarily need to run the compiler if the compiler's documented minimum version is higher. However, the generated artifacts and Runtime must work on those versions.

Do not silently change the documented minimum compiler version.

## 3. Inspect and Execute the GitHub Actions Workflow

Inspect:

`.github/workflows/protected-artifacts.yml`

Verify that it:

1. Uses the intended PHP versions.
2. Executes the correct Build API tests.
3. Executes the Runtime regression tests.
4. Tests generated artifacts rather than only testing source code.
5. Produces independent test results for each PHP version.
6. Fails when a required test fails.
7. Does not silently skip required versions.
8. Uses reproducible dependency installation.
9. Does not require Composer on the customer Runtime; the Native PHP Sodium
   extension is mandatory in the target website SAPI.

Run the workflow using the repository's supported local or CI procedure.

If GitHub Actions is required, use the actual workflow execution and inspect its results.

Do not mark a workflow as passed merely because its YAML is valid.

## 4. Runtime Compatibility Tests

Execute the complete Runtime test suite on PHP 8.0 through 8.5.

At minimum, verify:

- Runtime bootstrap loading;
- generated Bootstrap syntax compatibility;
- ArtifactLoader initialization;
- SPB parsing;
- format version validation;
- digest verification;
- Ed25519 signature verification;
- package integrity failure;
- invalid signature rejection;
- Runtime/package compatibility checks;
- bytecode loading;
- VM execution;
- Native Bridge behavior;
- exported function invocation;
- exported class or method invocation where supported;
- exception handling;
- repeated module loading;
- multiple independent artifact loading.

Test the actual generated Bootstrap and SPB files on each PHP version.

Do not rely exclusively on unit tests that mock the Runtime Loader.

## 5. Build API Compatibility Tests

Run Build API tests on PHP 8.2, 8.3, 8.4 and 8.5.

Verify:

- independent source compilation;
- Bootstrap generation;
- SPB generation;
- signing;
- manifest generation;
- artifact ordering;
- Runtime bundle generation;
- deterministic output;
- cross-file dependency rejection;
- case-only path collision rejection;
- invalid input rejection.

For each PHP version, build the same fixture and compare the generated deployment outputs.

If byte-identical output is an existing requirement, verify it exactly. If environment-dependent metadata prevents byte-identical output, identify the source of nondeterminism and document it rather than weakening the test.

## 6. PHP 8.0 Syntax and Semantic Compatibility Audit

This is a critical requirement.

Inspect all customer-side Runtime PHP files and generated Bootstrap templates.

Verify that:

- no PHP 8.1+ syntax is used in code that must execute on PHP 8.0;
- no PHP 8.2+ syntax is used;
- no PHP 8.3+ syntax is used;
- no PHP 8.4+ syntax is used;
- no PHP 8.5+ syntax is used;
- all used built-in functions and APIs are available on PHP 8.0;
- type declarations and runtime behavior are compatible with PHP 8.0.

Use PHP 8.0 itself to lint and execute the relevant files.

Do not treat successful linting on PHP 8.5 as evidence of PHP 8.0 compatibility.

Do not solve compatibility problems by introducing version-specific customer installation requirements.

## 7. Fix Genuine Compatibility Problems

If tests fail:

1. Identify the exact failure.
2. Determine whether it is a syntax, API, semantic, dependency, or environment issue.
3. Fix the underlying problem.
4. Add a regression test.
5. Re-run the affected version.
6. Re-run the complete relevant matrix.

Do not:

- skip failing tests;
- weaken assertions;
- mark untested versions as passed;
- mock away actual compatibility requirements;
- change the required PHP range;
- introduce Composer requirements on customer servers;
- add proprietary or SPP-specific extension requirements. Native PHP Sodium
  remains required by the accepted Runtime provider direction.
- introduce `eval()`;
- embed private signing keys in Runtime;
- bypass package verification;
- change the approved artifact contract.

If a defect requires an architectural decision, stop and document it instead of making an unapproved change.

## 8. Verify Runtime Deployment Independence

Confirm that the product Runtime bundle:

- contains all required customer-side dependencies;
- does not require Composer on the customer's server;
- requires Native PHP Sodium in the actual SAPI used by the protected product;
- requires `PHP_INT_SIZE === 8` in the actual SAPI used by the protected
  product; PHP 32-bit environments are unsupported;
- does not require shell access;
- does not require custom native extensions; the standard PHP Sodium
  extension is mandatory;
- contains no private signing key;
- can verify the generated SPB packages;
- can execute protected modules on PHP 8.0–8.5.

The Build environment may use Composer and development dependencies.

Clearly distinguish Build environment dependencies from customer Runtime dependencies.

## 9. Update Documentation

Update:

### `docs/IMPLEMENTATION-STATUS.md`

Include:

- actual tested PHP versions;
- Build API test results;
- Runtime test results;
- failed and fixed compatibility issues;
- skipped or unavailable environments;
- exact remaining blockers;
- final Phase 6 readiness status.

### `docs/build/PHP-COMPATIBILITY.md`

Create a detailed compatibility document containing:

- compiler PHP requirements;
- Runtime PHP requirements;
- Bootstrap compatibility;
- required PHP APIs;
- compatibility test methodology;
- version-specific limitations;
- actual test evidence.

### `.github/workflows/protected-artifacts.yml`

Update only if necessary to make the compatibility workflow complete and reliable.

## 10. Final Acceptance Criteria

Phase 6 can be marked `READY` only if:

1. Build API tests pass on PHP 8.2–8.5.
2. Runtime tests pass on PHP 8.0–8.5.
3. Generated Bootstrap files work on PHP 8.0–8.5.
4. Real SPB packages are loaded and verified on PHP 8.0–8.5.
5. No customer Runtime dependency requires Composer or a custom extension;
   native PHP Sodium is required and must be validated in the target SAPI.
6. Package verification occurs before execution.
7. No private signing key is present in customer Runtime artifacts.
8. All failures have been fixed or explicitly classified as blocking.
9. All required tests have actual execution evidence.
10. Documentation reflects the actual results.

## 11. Final Report

Provide:

- exact workflow execution results;
- PHP version matrix;
- Build API results;
- Runtime results;
- Bootstrap compatibility results;
- SPB verification results;
- compatibility defects discovered;
- fixes implemented;
- test commands;
- relevant log references;
- documentation changes.

Set exactly one status:

- `READY`
- `BLOCKED`
- `READY_WITH_LIMITATIONS`

Use `READY` only when every mandatory acceptance criterion passes.

If any required version was not actually tested, do not report `READY`.

Do not start Phase 8 or the WordPress End-to-End PoC.

Stop after completing this task and wait for approval.