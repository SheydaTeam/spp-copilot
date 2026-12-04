# SPP — Phase 8 Revision: Web Compiler Application Based on Protected PHP Artifacts

You are implementing Phase 8 of Sheyda PHP Protector.

This phase builds the PHP/HTML/CSS/JavaScript web application that accepts PHP files or ZIP archives and returns protected artifacts.

The application must use the official Phase 6 Protected PHP Artifact and Build Application API.

Do not implement a second compiler, bytecode generator, SPB builder, signing engine, or Runtime Loader.

## 1. Mandatory preflight

Before implementation, inspect and verify:

- all SPP core specifications and approved ADRs;
- Phase 4 Runtime/VM;
- Phase 5 Native Bridge;
- revised Phase 6 Build API;
- `docs/build/PROTECTED-PHP-ARTIFACT.md`;
- `docs/runtime/PROTECTED-ARTIFACT-LOADER.md`;
- `docs/build/BUILD-MANIFEST.md`;
- `docs/build/PRODUCT-INTEGRATION.md`;
- `docs/IMPLEMENTATION-STATUS.md`.

Verify through actual tests that the Phase 6 API can produce:

- one PHP bootstrap and its matching SPB;
- multiple independent PHP bootstrap/SPB pairs;
- one product-level Runtime distribution;
- a complete machine-readable artifact manifest.

Verify that generated bootstraps call the real Runtime Loader API.

If these contracts or implementations are incomplete, stop at preflight and report the exact missing decision or test. Do not implement the web application against assumptions.

## 2. Fixed architecture decisions

The following decisions are approved and must not be changed:

- PHP output is a generated bootstrap.
- Every PHP source unit is compiled independently.
- Each source unit gets its own SPB.
- Each source unit gets its own corresponding bootstrap.
- One Runtime distribution is included per product/build set, not per PHP file.
- ZIP input produces one ZIP output.
- ZIP structure and filename case must be preserved.
- Multiple PHP input must never be converted into ZIP.
- Single PHP input must never be converted into ZIP.
- The official Phase 6 Build API is the only compilation/build entry point.
- Product licensing remains outside SPP.

## 3. Important output model

A protected PHP bootstrap depends on its matching SPB and the product Runtime.

Therefore, the web application must distinguish:

- PHP bootstrap files;
- SPB companion files;
- product-level Runtime files.

Do not claim that the PHP bootstrap is independently executable without these dependencies.

### 3.1 Single PHP input

For one input such as `plugin.php`, the application must return a downloadable artifact set containing:

- `plugin.php` — generated bootstrap;
- `plugin.spb` — matching signed package;
- the complete product Runtime distribution.

Do not create a ZIP.

Present the PHP file as the primary output and expose the companion SPB and Runtime files as separate downloads or as a clearly organized list of individual downloads.

Do not omit Runtime files merely because the user selected only one PHP file.

### 3.2 Multiple PHP inputs

For multiple inputs such as:

- `Admin.php`
- `Product.php`
- `Helper.php`

The application must return:

- `Admin.php` and `Admin.spb`;
- `Product.php` and `Product.spb`;
- `Helper.php` and `Helper.spb`;
- one shared product Runtime distribution.

Requirements:

- preserve the original input order in the result manifest and UI;
- provide a separate PHP download for every input;
- provide a separate matching SPB download for every input;
- expose Runtime files as individual downloads or an explicitly documented Runtime file list;
- never convert the result into ZIP;
- never silently merge independent compilation units;
- never silently reorder or omit files.

The application may group each bootstrap with its matching SPB in the UI, but the actual files must remain separately downloadable.

If browser download restrictions prevent automatic downloading of all files, provide explicit download actions. Do not change the output format.

### 3.3 ZIP input

For one ZIP archive:

- inspect every entry at every directory depth;
- identify PHP entries;
- submit each PHP source unit to the Phase 6 API as an independent compilation unit;
- obtain a bootstrap and SPB for each PHP entry;
- place each generated bootstrap at the corresponding original PHP path;
- place each matching SPB at the exact companion path defined by the approved artifact contract;
- include exactly one product Runtime distribution;
- preserve all non-PHP files and paths;
- reconstruct one ZIP archive.

The result must be one ZIP archive, not a set of individual downloads.

## 4. Output mapping and collision handling

Use the exact artifact mapping contract returned by Phase 6.

Do not independently invent SPB filenames or bootstrap-to-package mappings.

For each input PHP entry, the result must identify:

- original input path;
- output bootstrap path;
- matching SPB path;
- package identifier;
- artifact digest;
- build diagnostics.

The product Runtime must have one deterministic, documented location inside the ZIP.

Before rebuilding, detect collisions with existing archive entries.

Examples of collisions include:

- an existing `plugin.spb` when the generated companion is also `plugin.spb`;
- an existing `spp-runtime/` directory with incompatible content;
- case-only collisions;
- a generated output path that conflicts with a non-PHP asset.

Never overwrite or silently rename an existing entry to resolve a collision. Fail the ZIP job with a precise diagnostic unless the Phase 6 contract defines an approved safe resolution.

## 5. Independent compilation limitations

Every PHP entry is compiled independently.

The web application must not attempt to solve cross-file PHP dependencies itself.

Use Phase 6 diagnostics to report unsupported dependencies, including where applicable:

- cross-file class references;
- cross-file function references;
- cross-file constants;
- traits and interfaces;
- inheritance across source units;
- include/require dependencies;
- unresolved namespace/import dependencies.

If an input set cannot be safely compiled under the approved independent model, fail the job and identify the affected paths.

Do not silently switch to combined-module compilation.

Explain this limitation in the End User Guide.

## 6. ZIP preservation requirements

Implement ZIP processing that preserves:

- original relative paths;
- exact filename case;
- nested directory hierarchy;
- empty directories;
- duplicate basenames in different folders;
- all non-PHP file contents byte-for-byte where practical;
- non-PHP entry paths and names.

Case-distinct examples such as `Admin.php` and `admin.php` must remain distinct.

Do not assume that the host filesystem is case-sensitive.

Prefer an archive-entry-oriented processing design that does not require extracting all entries into a filesystem that may collapse case-distinct names.

If the selected ZIP library or filesystem cannot preserve a required distinction, reject the archive with a clear error. Never silently merge, overwrite, or rename entries.

### 6.1 ZIP security

Implement:

- Zip Slip prevention;
- absolute path rejection;
- drive-letter path rejection;
- `..` traversal rejection;
- NUL and invalid path rejection;
- explicit symlink policy (default: reject);
- duplicate entry detection;
- case-collision detection;
- entry count limits;
- per-entry expanded-size limits;
- total expanded-size limits;
- compression-ratio limits;
- path length and directory depth limits;
- streaming extraction/processing limits;
- malformed ZIP rejection;
- ZIP bomb resistance;
- isolated per-job workspaces;
- cleanup after completion, failure, and expiration.

Never execute uploaded PHP files or any archive entry.

## 7. Phase 6 API integration

Create a thin application adapter for the Phase 6 Build API.

The web application may:

- validate user input;
- inspect archive entries;
- prepare source-unit requests;
- invoke the official Build API;
- map returned artifacts to requested output paths;
- reconstruct ZIP;
- present diagnostics;
- provide downloads.

It must not:

- parse PHP independently to create bytecode;
- generate SPB sections itself;
- sign packages itself;
- generate an alternative bootstrap implementation;
- implement another Runtime Loader;
- modify package bytes after signing.

If the API is in-process, call it directly through PHP. Do not add unnecessary HTTP calls between components in the same application.

## 8. Runtime distribution handling

The Runtime distribution must be included exactly once per output product/build set.

For single and multiple PHP input modes:

- expose every required Runtime file through the download interface;
- preserve its directory structure in the result manifest;
- do not create a ZIP as a shortcut.

For ZIP mode:

- place the Runtime distribution at the location defined by the approved Phase 6 product layout;
- ensure every generated bootstrap resolves the same product Runtime correctly;
- do not duplicate the Runtime under each nested directory.

The web application must not modify Runtime files or public-key configuration.

## 9. Web interface

Implement a responsive interface using PHP, HTML, CSS, and JavaScript.

Required input modes:

1. One PHP file.
2. Multiple PHP files.
3. One ZIP archive.

Required UI:

- drag-and-drop where practical;
- input mode and file selection;
- ordered list of selected PHP files;
- ZIP inventory;
- discovered PHP paths;
- count of non-PHP assets;
- validation feedback;
- compile action;
- truthful progress/status;
- per-file diagnostics;
- output manifest summary;
- individual downloads for single/multiple PHP modes;
- one ZIP download for ZIP mode.

Do not show fabricated progress percentages.

For multiple PHP files, visibly group each bootstrap with its matching SPB and clearly show the shared Runtime files.

## 10. Job lifecycle and isolation

Implement explicit states such as:

`CREATED`, `UPLOADED`, `VALIDATING`, `INSPECTING`, `COMPILING`, `ASSEMBLING`, `COMPLETED`, `FAILED`, `EXPIRED`.

Requirements:

- unpredictable job identifiers;
- per-job private workspaces;
- job ownership and authorization;
- output manifest;
- download authorization;
- expiration and cleanup;
- storage quotas;
- bounded resource consumption;
- no cross-job access;
- no public exposure of internal paths.

Do not rely only on an unguessable job ID for authorization.

## 11. Web security

Implement and test:

- authentication/authorization appropriate to the approved deployment model;
- CSRF protection;
- rate limiting;
- upload limits;
- content and extension validation;
- randomized storage names;
- safe download response headers;
- IDOR prevention;
- private temporary storage outside the document root;
- no source-code or secret logging;
- no stack traces or private filesystem paths in user-facing errors;
- no uploaded PHP execution.

Do not expose signing private keys or compiler secrets to the frontend.

The application must not implement product licensing or activation.

## 12. Documentation

Create or update `docs/USER-GUIDE.md`.

It must contain two independent sections.

### Part A — Developer/Operator Guide

Explain step by step:

1. Prerequisites.
2. Repository setup.
3. Verifying Phase 6 readiness.
4. Installing development dependencies.
5. Building and testing the SPP core.
6. Configuring the web application.
7. Configuring the web server and document root.
8. Configuring private storage and workspaces.
9. Setting permissions and ownership.
10. Configuring PHP upload, memory, execution-time, and request limits.
11. Configuring ZIP processing limits.
12. Configuring authentication and authorization.
13. Configuring CSRF, quotas, and rate limits.
14. Configuring access to the Phase 6 Build API.
15. Ensuring signing keys remain in the trusted build environment.
16. Running locally.
17. Deploying to production.
18. Monitoring jobs, storage, and failures.
19. Configuring cleanup and retention.
20. Updating the web application and Runtime distribution.
21. Backup and recovery.
22. Security hardening.
23. End-to-end verification.
24. Rollback.

For each step include:
- purpose;
- prerequisites;
- exact commands or configuration examples where applicable;
- files to create/edit;
- expected result;
- verification procedure;
- common errors and fixes.

Mark all environment-specific values as placeholders.

### Part B — End User Guide

Explain:

1. Accessing the tool.
2. Authentication if required.
3. Uploading one PHP file.
4. Uploading multiple PHP files.
5. Understanding input order.
6. Uploading a ZIP.
7. Reviewing detected PHP entries.
8. Starting compilation.
9. Reading diagnostics.
10. Downloading bootstrap files.
11. Downloading matching SPB files.
12. Downloading Runtime files.
13. Downloading the final ZIP in ZIP mode.
14. Replacing original files safely.
15. Installing/updating the WordPress product.
16. Verifying that the product works.
17. Troubleshooting.

Clearly state that the PHP bootstrap requires its matching SPB and product Runtime.

Explain that multiple PHP inputs are compiled independently and that unsupported cross-file dependencies will be rejected.

The application supplies the Runtime files and does not require the customer
to install Composer or a proprietary extension. It must clearly state that
the customer's website PHP SAPI must have the native PHP Sodium extension
enabled, with libsodium >=1.0.18. CLI status alone does not prove availability
in PHP-FPM or Apache. The application or installed Runtime must provide an
actionable failure diagnostic; customers whose host does not provide Sodium
must ask their hosting provider to enable it or use a compatible environment.
Do not promise that shared hosting providers support this requirement.

## 13. Additional documentation

Create:

- `docs/web-tool/ARCHITECTURE.md`
- `docs/web-tool/INPUT-OUTPUT-CONTRACT.md`
- `docs/web-tool/ZIP-PRESERVATION.md`
- `docs/web-tool/SECURITY.md`
- `docs/web-tool/DEPLOYMENT.md`
- `docs/web-tool/OPERATIONS.md`
- `docs/web-tool/TROUBLESHOOTING.md`
- `docs/USER-GUIDE.md`
- update `docs/IMPLEMENTATION-STATUS.md`

All documentation must reflect actual behavior.

## 14. Tests

### Single PHP mode
- one input returns one bootstrap;
- matching SPB is available;
- complete Runtime distribution is available;
- no ZIP is created;
- bootstrap references correct SPB and Runtime.

### Multiple PHP mode
- each input returns a separate bootstrap;
- each input returns a separate SPB;
- one shared Runtime distribution is returned;
- input order is preserved;
- no ZIP is created;
- same basenames in different logical paths do not collide;
- case-distinct filenames remain distinct;
- unsupported cross-file dependencies fail clearly.

### ZIP mode
- root-level PHP discovery;
- nested PHP discovery;
- one bootstrap and SPB per PHP entry;
- one Runtime distribution;
- nested paths preserved;
- empty directories preserved;
- `Admin.php` and `admin.php` remain distinct;
- duplicate basenames in different directories preserved;
- non-PHP contents remain unchanged;
- output is one ZIP;
- no partial ZIP is delivered on compilation failure;
- generated path collisions are rejected safely.

### Security
- malformed ZIP;
- Zip Slip;
- absolute paths;
- symlinks;
- ZIP bombs;
- size limits;
- duplicate entries;
- case collisions;
- workspace isolation;
- authorization and IDOR;
- CSRF;
- rate limiting;
- expiration and cleanup;
- no PHP execution;
- no secret leakage.

### Browser tests
Verify exact output type and download behavior for all three modes.

## 15. Acceptance criteria

Phase 8 is complete only when:

1. The web application uses the official Phase 6 API.
2. Single PHP input returns a bootstrap, matching SPB, and Runtime files as separate downloads.
3. Multiple PHP input returns separate ordered bootstrap/SPB pairs and one shared Runtime distribution, never ZIP.
4. ZIP input returns exactly one ZIP.
5. ZIP PHP entries are replaced at their original logical paths.
6. ZIP structure, empty directories, filename case, and non-PHP assets are preserved.
7. Every bootstrap references the correct SPB and product Runtime.
8. Independent compilation limitations are documented and enforced.
9. No partial or misleading successful output is delivered.
10. Upload, ZIP, job, and download security tests pass.
11. Developer/operator and end-user documentation is complete.
12. Tests pass on the supported PHP matrix or all gaps are explicitly reported.

## 16. Final report and stop condition

Report:

- implemented application architecture;
- exact Phase 6 API integration;
- exact output behavior for each input mode;
- sample output manifests;
- ZIP preservation evidence;
- security controls and residual risks;
- deployment procedure;
- tests executed and actual results;
- PHP versions tested;
- known limitations;
- documentation paths;
- readiness status: `READY` or `BLOCKED`.

Do not claim completion without test evidence.

Stop after Phase 8. Do not duplicate or redesign Phase 6 build infrastructure in this phase.