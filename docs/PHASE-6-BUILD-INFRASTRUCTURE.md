# Sheyda PHP Protector — Phase 6: Build Infrastructure & Product Integration

**Phase:** 6  
**Project:** Sheyda PHP Protector (SPP)  
**Status:** Implementation phase  
**Depends on:** Phases 0–5  
**Primary outcome:** A stable, reusable build infrastructure that turns approved PHP source inputs into validated and signed SPP-protected artifacts, and integrates that infrastructure into Sheyda product development workflows.

---

## 1. Purpose

Phase 6 builds the **internal build infrastructure** used by developers and other tools to compile and package PHP code with SPP.

This phase is responsible for the compiler-facing application API, build orchestration, product integration, package validation, signing integration, and build reporting.

It is **not** responsible for building a public-facing or browser-based upload application. The web application belongs exclusively to Phase 8 and must consume the APIs and services delivered by this phase.

The central design rule is:

> Implement the build and compilation capabilities once. Expose them through stable interfaces so CLI tools, automated release pipelines, and the Phase 8 web application can reuse them without duplicating compiler or packaging logic.

## 2. Scope

### 2.1 In scope

1. A stable programmatic API for invoking the SPP compiler.
2. A build orchestration layer that coordinates analysis, compilation, bytecode generation, package creation, validation, and signing.
3. Build input and output contracts.
4. Product/module build configuration.
5. Dependency and cross-file symbol handling within the capabilities approved by the PHP subset and compiler specifications.
6. Deterministic build behavior where technically achievable.
7. Package integrity and signature verification as part of the build validation workflow.
8. Secure signing integration using the approved cryptographic design.
9. Build diagnostics, structured results, and machine-readable manifests.
10. Internal CLI or developer-facing commands where useful.
11. Integration examples for Sheyda WordPress products.
12. Automated tests, CI integration, and operational documentation for the build infrastructure.

### 2.2 Explicitly out of scope

Do not implement the following in Phase 6:

- Web UI or browser-based upload screens.
- HTML, CSS, or JavaScript frontend for uploading source files.
- Multi-file browser upload workflows.
- ZIP upload, ZIP extraction, or ZIP reconstruction as a user-facing feature.
- ZIP path/case-preservation workflows for uploaded customer archives.
- Browser progress UI or download management.
- Public user accounts, client access portals, or customer-facing job dashboards.
- A second compiler implementation.
- SPP licensing, activation, subscription checks, or license-server communication. Product licensing remains the responsibility of the designated external licensing provider.
- Runtime or VM functionality already assigned to earlier phases, except for calling its approved validation interfaces.

If a build pipeline needs to accept a directory or a configured product source tree, that is an internal developer/build operation. It must not evolve into a generic customer-facing ZIP processing application.

## 3. Architectural boundary

The Phase 6 build infrastructure must expose a stable application-level interface. Phase 8 will call this interface.

Recommended logical flow:

```text
Developer / CI / Internal CLI / Phase 8 Web Application
                         |
                         v
                 Build Application API
                         |
                         v
                  Build Orchestrator
                         |
       +-----------------+------------------+
       |                 |                  |
       v                 v                  v
 Compiler Service   Dependency Model   Build Config
       |                 |                  |
       +-----------------+------------------+
                         |
                         v
                Bytecode / SPB Builder
                         |
                         v
                Package Validator
                         |
                         v
                 Signing Service
                         |
                         v
                Build Result + Manifest
```

The API must not expose internal mutable compiler state. Inputs and outputs should use explicit DTOs/value objects or another project-consistent contract.

## 4. Stable compiler/build API

Design and implement a documented API that can be called from PHP code without invoking shell commands.

The API should support, as appropriate to the approved compiler model:

- compiling one source unit;
- compiling a set of related source units as a module/build;
- passing explicit build configuration;
- selecting the target SPP/package format version;
- selecting approved compiler options;
- receiving structured diagnostics;
- receiving output artifacts and a manifest;
- validating the generated package;
- requesting signing through a trusted signing service.

Do not assume that independent PHP files can always be compiled independently. The API must reflect the actual compiler semantics for namespaces, imports, declarations, cross-file references, autoloading, and module boundaries.

### 4.1 API requirements

- Stable public method signatures for internal consumers.
- Explicit input validation.
- No reliance on global mutable state.
- Deterministic error/result representation.
- No `eval()`.
- No execution of source files.
- No shell execution as a requirement for the PHP API.
- No leakage of private signing key material through API results, logs, exceptions, or manifests.
- Clear distinction between compilation errors, validation errors, signing errors, and I/O errors.
- Versioned API contract or a documented compatibility policy.

### 4.2 Illustrative contract

The following is conceptual only. Adapt names and types to repository conventions:

```php
$result = $buildService->build(
    BuildRequest::fromArray([
        'source_units' => $sourceUnits,
        'module'       => $moduleConfig,
        'target'       => 'spb-1',
    ])
);

if (!$result->isSuccessful()) {
    foreach ($result->diagnostics() as $diagnostic) {
        // Present structured diagnostic to the caller.
    }
}
```

Do not copy this example blindly if the repository has an established API design.

## 5. Build orchestration

Implement a single orchestration path for all build consumers.

Responsibilities:

1. Validate build request and configuration.
2. Resolve source units and module boundaries.
3. Invoke the compiler/analyzer pipeline.
4. Resolve supported cross-file references.
5. Generate bytecode and package sections.
6. Build the SPB artifact.
7. Validate container structure and bytecode/package invariants.
8. Calculate required digests.
9. Sign the package using the approved signing implementation.
10. Verify the resulting signature and package integrity.
11. Produce a build manifest and structured diagnostics.
12. Publish the artifact only after all required stages succeed.

Builds should be atomic where practical: incomplete artifacts must not be reported or published as successful outputs.

## 6. Product and module integration

Define how a WordPress product is represented as an SPP build target.

Document and implement:

- product/module identifier rules;
- source inclusion and exclusion rules;
- mapping between source files and compiled units;
- treatment of public assets (CSS, JS, images, fonts, language files);
- treatment of bootstrap/entry files;
- module dependencies;
- supported include/require behavior or explicit rejection rules;
- output layout expected by the SPP Runtime;
- compatibility between package version and runtime version;
- package metadata required by the runtime.

Do not automatically protect every file in a product directory. The build configuration must explicitly identify protected PHP source and pass-through assets.

Do not change public asset contents unless a separate, approved requirement explicitly requires it.

## 7. Signing and key management integration

Use only the cryptographic design approved by the relevant ADRs and package specification.

Requirements:

- Private signing keys remain in a trusted developer/build environment.
- Private keys must never be embedded in the Runtime or output package.
- Signing key access must be narrowly scoped.
- Key identifiers and rotation behavior must follow the approved package format.
- Build logs and manifests must not contain private key material.
- Verify the completed artifact after signing.
- Fail closed if signing is required but the approved signing capability is unavailable.
- Do not invent a custom cryptographic algorithm.
- Do not implement optional package encryption unless an approved ADR defines a viable key-management model.

Signing is publisher authenticity and package integrity. It is not product licensing or customer activation.

## 8. Build manifest and diagnostics

Produce a machine-readable manifest containing only approved non-secret metadata, such as:

- SPP/compiler version;
- package format version;
- module/product identifier;
- build identifier;
- source-unit identifiers or safe relative paths;
- output artifact identifiers;
- artifact digests;
- signing key identifier;
- build timestamp, if required by the reproducibility policy;
- diagnostics summary.

Define whether absolute source paths are excluded from distributable manifests.

Diagnostics should include:

- stable diagnostic code;
- severity;
- source unit/path where safe;
- line and column when available;
- feature or compiler stage;
- concise message;
- actionable remediation where possible.

Never include full source contents, secrets, private paths, or cryptographic key material in public-facing diagnostics.

## 9. CLI and automation integration

A developer-facing CLI may be implemented to exercise the same Build Application API.

Requirements:

- CLI must be a thin adapter, not a second build implementation.
- It must support documented build configuration.
- It must return meaningful process exit codes.
- It must support machine-readable output where useful.
- It must not expose signing secrets in command-line arguments.
- It must be suitable for CI/release automation.
- Any environment-specific configuration must be documented with placeholders.

CI should run build, validation, signature verification, and relevant compatibility tests.
The customer Runtime's Native Sodium preflight and direct native verification
path must be tested separately from build-time signing. Composer may be used
for build tooling, but no Sodium Compat package or Ed25519 implementation may
be copied into the Runtime artifact. Runtime compatibility checks must verify
Native Sodium and 64-bit PHP in the actual target PHP SAPI.
`PHP_INT_SIZE MUST equal 8.` PHP 32-bit environments are unsupported.
Record the web SAPI PHP version, integer size, OS, architecture, Sodium
extension state, and required native function availability/origin. CLI
success does not establish that PHP-FPM or Apache is configured compatibly.

## 10. Testing requirements

Add tests for:

1. Single source-unit build.
2. Multi-source module build.
3. Namespace/import resolution.
4. Cross-file declarations according to the supported model.
5. Unsupported include/require or dynamic behavior.
6. Deterministic output where promised.
7. Build configuration validation.
8. Package section and metadata correctness.
9. Bytecode/package validation failure.
10. Signature generation and verification.
11. Missing or invalid signing key behavior.
12. Key identifier and rotation compatibility.
13. Atomic output behavior on failure.
14. Manifest correctness and secret exclusion.
15. Product asset pass-through.
16. PHP 8.0–8.5 compatibility according to the project matrix.
17. API compatibility tests for consumers.

Use representative real WordPress product code in addition to small synthetic fixtures. Do not claim compatibility with a product or feature that has not been tested.

## 11. Documentation deliverables

Create or update:

- `docs/build/BUILD-ARCHITECTURE.md`
- `docs/build/BUILD-API.md`
- `docs/build/BUILD-CONFIGURATION.md`
- `docs/build/PRODUCT-INTEGRATION.md`
- `docs/build/SIGNING-INTEGRATION.md`
- `docs/build/BUILD-MANIFEST.md`
- `docs/build/CLI-AND-CI.md`
- `docs/IMPLEMENTATION-STATUS.md`

Documentation must describe the actual implementation, not intended future behavior.

## 12. Acceptance criteria

Phase 6 is complete only when:

1. A stable PHP-callable Build Application API exists.
2. The API invokes the official compiler and package builder.
3. Single-unit and supported multi-unit builds work.
4. Cross-file behavior is explicitly defined and tested.
5. Build output is validated before success is reported.
6. Signing uses the approved implementation and key-management rules.
7. Private signing keys are never included in customer artifacts or logs.
8. Build manifests and diagnostics are structured and safe.
9. Product integration rules are documented and tested.
10. CLI/CI consumers use the same API rather than duplicate logic.
11. Tests pass on the declared PHP compatibility matrix.
12. Documentation matches actual behavior.
13. The Phase 8 web application can consume the API without reimplementing compiler, bytecode, packaging, validation, or signing logic.

## 13. Required final report

At completion, report:

- implemented API and its compatibility policy;
- build pipeline stages;
- product/module model;
- signing integration and key handling;
- manifest schema;
- tests executed and actual results;
- PHP versions tested;
- known limitations;
- documentation paths;
- readiness status: `READY` or `BLOCKED`.

Do not claim completion based only on code generation. Run the tests and provide evidence.