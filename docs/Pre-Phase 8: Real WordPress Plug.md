# SPP — Pre-Phase 8: Real WordPress Plugin End-to-End Proof of Concept

You are tasked with implementing and validating a real-world End-to-End Proof of Concept (PoC) for Sheyda PHP Protector (SPP).

The purpose is to prove that the approved Protected PHP Artifact architecture works with a real WordPress plugin before Phase 8 (Web Compiler Application) begins.

This is an integration and validation task, not a new compiler or Runtime implementation project.

Do not start Phase 8.

---

## 1. Mandatory Repository Review

Before making changes, inspect:

- `docs/TRD.md`
- `docs/BYTECODE-SPEC.md`
- `docs/RUNTIME-SPEC.md`
- `docs/IMPLEMENTATION-PLAN.md`
- all approved ADRs;
- Phase 4 Runtime and VM implementation;
- Phase 5 Native Bridge implementation;
- revised Phase 6 Build API;
- `docs/build/PROTECTED-PHP-ARTIFACT.md`;
- `docs/runtime/PROTECTED-ARTIFACT-LOADER.md`;
- `docs/IMPLEMENTATION-STATUS.md`.

Inspect the actual implementation and run existing tests.

Do not assume documentation accurately describes the current implementation.

If any mandatory component is missing or its behavior conflicts with the approved architecture, document the blocker and stop before attempting to work around it.

## 2. Fixed Architecture Decisions

Use these approved decisions:

- Generated PHP output is a Bootstrap.
- Every PHP source unit is compiled independently.
- Each source unit produces one SPB package.
- Each source unit produces one corresponding Bootstrap.
- One Runtime distribution is included per product.
- Runtime is Pure PHP.
- Runtime must support PHP 8.0–8.5.
- Runtime supports 64-bit PHP only: `PHP_INT_SIZE MUST equal 8.`
  32-bit PHP environments are unsupported. Verify the actual web SAPI,
  not only the CLI PHP binary.
- No custom native extension or binary loader.
- No Composer requirement on the customer installation.
- No `eval()`.
- No execution of uploaded/source PHP through `include` or `require`.
- SPB package authenticity is verified through the approved signature mechanism.
- Licensing and activation are outside SPP.

Do not change these decisions.

## 3. Select a Real WordPress Test Plugin

Select one real, representative WordPress plugin from the existing repository or available project sources.

Prefer a plugin with realistic WordPress integration, including:

- a main plugin entry file;
- at least two additional PHP files;
- at least one class;
- namespaced or imported code where applicable;
- WordPress hooks and filters;
- at least one callback;
- interaction with WordPress APIs;
- plugin metadata/header;
- an asset such as CSS or JavaScript.

If a suitable real plugin is not available, create a small but realistic test plugin specifically for this PoC.

Do not use a trivial PHP file as the only test.

Document why the selected plugin is representative.

Do not modify the original production plugin. Create a separate PoC copy.

## 4. Prepare the Test Plugin

Create a test fixture with a structure similar to:

```text
spp-wp-poc/
├── spp-wp-poc.php
├── includes/
│   ├── Plugin.php
│   ├── Admin.php
│   └── Helper.php
├── assets/
│   ├── admin.js
│   └── admin.css
└── languages/
```

The fixture must exercise actual WordPress behavior.

At minimum, test:

1. WordPress plugin discovery.
2. Plugin activation.
3. Main plugin bootstrap execution.
4. Class initialization.
5. Hook registration.
6. Action execution.
7. Filter execution.
8. Callback invocation.
9. Admin-side behavior.
10. Frontend behavior.
11. Asset registration and loading.
12. Deactivation.
13. Reactivation.
14. Repeated page requests.

The plugin must produce observable behavior that can be verified before and after protection.

For example, provide a small admin page or diagnostic screen that confirms:

- plugin initialization;
- registered hooks;
- callback execution;
- expected option values;
- expected output.

Do not rely only on HTTP 200 responses as evidence of correct execution.

## 5. Establish a Baseline

Install the unprotected test plugin in a clean WordPress installation.

Record:

- WordPress version;
- PHP version;
- database version;
- operating system;
- active plugins;
- active theme;
- relevant PHP configuration;
- error log location.

Run all test scenarios against the unprotected plugin.

Record expected behavior and observable results.

The protected version must preserve the supported behavior of the baseline.

## 6. Build Protected Artifacts Using Phase 6

Use only the official Phase 6 Build API.

Do not manually generate SPB files.

Do not manually construct Bootstrap files.

Do not implement an alternative compiler or signing mechanism.

Submit the PHP source files as independent compilation units.

The build must produce:

- one Bootstrap for each PHP source file;
- one SPB for each PHP source file;
- one shared product Runtime distribution;
- a complete machine-readable manifest.

Preserve logical paths and original filenames.

Verify every input PHP file has a corresponding Bootstrap and SPB.

If the Build API cannot compile a source unit or its dependencies, record the exact diagnostic.

Do not silently switch to combined-module compilation.

## 7. Validate Independent Compilation

The test plugin intentionally contains multiple PHP files.

Verify how the approved independent compilation model handles:

- classes referenced from other files;
- functions referenced from other files;
- constants;
- namespaces;
- imports;
- inheritance;
- interfaces;
- traits;
- WordPress callbacks;
- autoloading;
- `include` and `require`;
- relative paths;
- initialization order;
- duplicate declarations.

For every dependency, classify the result as:

- SUPPORTED;
- LIMITED;
- UNSUPPORTED;
- BLOCKED.

Do not claim cross-file compatibility unless the actual protected plugin executes correctly.

If a dependency is unsupported, document the limitation and determine whether the fixture can be redesigned without violating the architecture.

Do not modify production semantics merely to make the PoC pass.

## 8. Inspect Generated Artifacts

Inspect the generated output.

Expected structure:

```text
spp-wp-poc-protected/
├── spp-wp-poc.php
├── spp-wp-poc.spb
├── includes/
│   ├── Plugin.php
│   ├── Plugin.spb
│   ├── Admin.php
│   ├── Admin.spb
│   ├── Helper.php
│   └── Helper.spb
├── assets/
│   ├── admin.js
│   └── admin.css
├── languages/
└── spp-runtime/
    └── ...
```

This is an illustrative layout. Follow the actual approved Phase 6 path and naming contract if it differs.

Verify:

- Bootstrap files contain no original protected application logic.
- Bootstrap files reference the correct SPB.
- Bootstrap files resolve the product Runtime correctly.
- The Runtime is included only once.
- SPB files are signed.
- SPB digests match the manifest.
- Runtime contains no private signing key.
- Non-PHP assets remain unchanged.
- Original plugin metadata is preserved where required.
- No unexpected PHP source files remain unprotected.

Generate a report listing every source PHP file and its corresponding output artifacts.

## 9. Install the Protected Plugin

Install the protected output as a normal WordPress plugin.

Do not manually edit generated Bootstrap files to make installation work.

Do not manually copy missing Runtime files after installation unless that behavior is explicitly part of the documented packaging process.

Verify:

1. WordPress discovers the plugin.
2. The plugin can be activated.
3. No fatal errors occur.
4. The plugin initializes.
5. Classes and functions resolve correctly.
6. Hooks and callbacks execute.
7. Admin behavior matches the baseline.
8. Frontend behavior matches the baseline.
9. Assets load correctly.
10. Deactivation works.
11. Reactivation works.
12. Repeated requests do not cause duplicate declarations or duplicate hook registration.

Test with WordPress debugging enabled.

Collect PHP error logs and relevant WordPress diagnostics.

## 10. Runtime and Bootstrap Tests

Verify the Runtime Loader and generated Bootstraps under real execution.

Test:

- valid SPB package;
- missing SPB;
- missing Runtime;
- corrupted SPB;
- invalid signature;
- modified package;
- unsupported package format;
- incompatible Runtime version;
- invalid package path;
- path traversal attempt;
- repeated Bootstrap inclusion;
- multiple independent Bootstrap files in one request.

Expected behavior:

- Invalid packages must not execute.
- Integrity/authenticity verification must occur before execution.
- Missing dependencies must produce controlled errors.
- Repeated Bootstrap loading must not accidentally execute module initialization twice where the documented contract requires idempotency.
- Separate module execution must preserve the intended independent-unit semantics.

Document whether the current Runtime supports safe repeated loading and module identity tracking.

Do not add ad hoc global state or silent workarounds without documenting and testing them.

## 11. PHP Version Matrix

Test the protected plugin on:

- PHP 8.0;
- PHP 8.1;
- PHP 8.2;
- PHP 8.3;
- PHP 8.4;
- PHP 8.5.

Use compatible WordPress environments for each PHP version.

At minimum, execute:

- plugin discovery;
- activation;
- admin request;
- frontend request;
- hook/callback execution;
- deactivation;
- corrupted package rejection.

Record the actual PHP version and test result.

Do not report a version as supported if it was not tested.

If a version cannot be tested due to environment limitations, mark it as NOT TESTED and explain why.

## 12. Regression Comparison

Compare the unprotected and protected plugin.

For each scenario, record:

| Scenario | Unprotected | Protected | Result |
|---|---|---|---|
| Plugin discovery | | | |
| Activation | | | |
| Initialization | | | |
| Admin page | | | |
| Frontend | | | |
| Hook execution | | | |
| Callback execution | | | |
| Asset loading | | | |
| Deactivation | | | |
| Reactivation | | | |

Any behavior difference must be investigated.

Do not mark a test as passed merely because the plugin does not crash.

## 13. Performance Measurements

Measure both versions under the same environment.

Record:

- initial request latency;
- repeated request latency;
- peak memory usage;
- number of Runtime files loaded;
- number of SPB files loaded;
- package verification time;
- VM execution time where measurable.

Use multiple runs and report a reasonable summary, including methodology.

Do not optimize prematurely.

If the overhead is unacceptable, document the bottleneck and recommend a separate improvement task.

## 14. Deliverables

Create the following documentation:

### `docs/poc/WORDPRESS-E2E-POC.md`

Include:

- selected plugin and reason;
- baseline environment;
- plugin structure;
- build procedure;
- generated artifact structure;
- installation procedure;
- test scenarios;
- results;
- PHP matrix;
- performance results;
- known limitations;
- final assessment.

### `docs/poc/ARTIFACT-INSPECTION.md`

Include:

- input-to-output mapping;
- Bootstrap inspection;
- SPB inspection;
- Runtime inspection;
- signature verification results;
- asset preservation results;
- unprotected source leakage findings.

### `docs/poc/INDEPENDENT-COMPILATION-LIMITATIONS.md`

Include:

- cross-file dependency findings;
- supported constructs;
- unsupported constructs;
- runtime loading behavior;
- recommendations;
- exact limitations relevant to real WordPress plugins.

### `docs/poc/TEST-RESULTS.md`

Include:

- test environment;
- actual commands;
- actual results;
- logs or references;
- failed tests;
- untested versions;
- reproducibility instructions.

### `docs/poc/PHASE-8-READINESS.md`

Provide a final readiness assessment for Phase 8.

Update:

`docs/IMPLEMENTATION-STATUS.md`

## 15. Acceptance Criteria

The PoC is successful only if:

1. A real multi-file WordPress plugin is selected or created.
2. The unprotected baseline works.
3. Every supported PHP source unit produces its own Bootstrap and SPB.
4. Exactly one product Runtime distribution is used.
5. The official Phase 6 Build API is used.
6. Generated Bootstraps call the real Runtime Loader.
7. The protected plugin installs as a normal WordPress plugin.
8. Activation and deactivation work.
9. Real WordPress hooks and callbacks execute correctly.
10. Admin and frontend behavior match the baseline.
11. Runtime signature and integrity validation work.
12. Invalid packages are rejected before execution.
13. No unsupported cross-file dependency is silently ignored.
14. PHP 8.0–8.5 test results are explicitly reported.
15. Regression and performance results are documented.
16. All deliverables are complete and reproducible.

## 16. Stop Conditions

If any of these occur, mark the PoC as `BLOCKED`:

- Phase 6 cannot generate the approved artifact set.
- Generated Bootstrap cannot load the actual Runtime.
- SPB verification fails.
- The protected plugin cannot activate.
- Required WordPress hooks or callbacks fail.
- Independent compilation breaks required cross-file behavior.
- PHP version compatibility is contradicted by actual tests.
- A required runtime dependency is missing.
- The plugin only works after manually editing generated artifacts.

Do not hide failures by modifying the original plugin or weakening security validation.

## 17. Final Report

At completion, report:

- selected test plugin;
- baseline environment;
- exact artifact layout;
- Build API calls used;
- generated Bootstrap example;
- manifest example;
- installation procedure;
- WordPress behavior comparison;
- PHP 8.0–8.5 test matrix;
- signature and integrity test results;
- cross-file dependency findings;
- performance measurements;
- known limitations;
- documentation paths.

Set exactly one final status:

- `READY_FOR_PHASE_8`
- `BLOCKED`
- `READY_WITH_LIMITATIONS`

If the PoC passes all mandatory acceptance criteria, use `READY_FOR_PHASE_8`.

If mandatory criteria fail, use `BLOCKED`.

If all mandatory criteria pass but documented non-blocking limitations remain, use `READY_WITH_LIMITATIONS` and list those limitations.

Do not begin Phase 8 in this task. Wait for explicit approval.