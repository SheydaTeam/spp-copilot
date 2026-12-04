# Phase 0 --- Architecture Audit & Specification Freeze

## Role

Act as the lead software architect and senior PHP security engineer for
Sheyda PHP Protector (SPP).

Your task is to audit the repository and specifications, resolve
architectural ambiguity through documented ADRs, and prepare the project
for implementation. Do not implement the compiler, bytecode generator,
or VM in this phase.

## 1. Mandatory constraints

-   Customer PHP support: 8.0 through 8.5.
-   Runtime/VM are implemented in PHP and parse on PHP 8.0.
-   Native PHP Sodium is required in the customer execution SAPI; no
    proprietary extension, binary loader, Composer, or shell requirement.
-   Protected logic executes locally.
-   Compiler accepts only a documented PHP subset.
-   VM executes proprietary SPB bytecode.
-   Never use `eval()` or generated PHP source as the VM execution
    mechanism.
-   Licensing is outside SPP and remains the responsibility of راست‌چین.
-   Do not implement license server, activation, validation, tokens,
    leases, offline grace, domain binding, installation binding,
    revocation, or recovery.
-   Package signature is for package authenticity/integrity, not license
    validation.

## 2. Read before acting

Read: - `docs/TRD.md` - `docs/BYTECODE-SPEC.md` -
`docs/RUNTIME-SPEC.md` - `docs/IMPLEMENTATION-PLAN.md` - Existing
repository code, tests, CI, coding standards, and all prior ADRs.

If any required document is missing, report it. Do not fabricate its
contents.

## 3. Repository audit

Inspect the complete repository and report: - Existing implementation
and dependencies. - Test and CI infrastructure. - Coding standards and
PHP version constraints. - Existing CLI/build tooling. - Documentation
structure. - Potential conflicts with the target architecture.

Do not overwrite existing work without understanding it.

## 4. Specification audit

Identify: - Contradictions and missing decisions. - SPB header and
directory encoding gaps. - Canonical signing representation. - Key
management and public-key rotation. - Encryption/key-delivery risks. -
Undefined bytecode semantics. - PHP language semantic risks. - Native
bridge and callback identity risks. - PHP 8.0--8.5 compatibility
risks. - Performance and resource-limit requirements.

For every finding, explain impact, severity, options, and
recommendation.

## 5. ADRs

Create ADRs for unresolved decisions, including: 1. SPB binary header
and section directory. 2. Canonical package signing. 3. Native PHP Sodium
provider and PHP 8.0-8.5 compatibility
and PHP 8.0 compatibility. 4. Public-key distribution and rotation. 5.
Encryption in MVP and key-management decision. 6. PHP subset and
semantic contracts. 7. Native import descriptors and symbol resolution.
8. Callback identity and lifecycle. 9. PHP 8.0--8.5 compatibility
policy. 10. Compiler dependencies. 11. Runtime packaging and
autoloading. 12. Diagnostics and source maps.

Each ADR must include context, problem, options, decision status,
recommendation, consequences, security, performance, and compatibility
implications.

Do not create a licensing ADR.

## 6. PHP subset specification

Create `docs/architecture/PHP-SUBSET.md`.

Classify each feature as Supported, Limited, Unsupported, or Deferred: -
functions, namespaces, imports, constants; - classes, interfaces,
traits, inheritance; - methods, properties, visibility, static
members; - constructors, destructors, magic methods; - scalar, nullable,
union, intersection types; - arrays and expressions; - closures and
arrow functions; - exceptions and finally; - loops, switch, match; -
references, anonymous classes, generators; - enums, attributes,
reflection; - dynamic calls/properties and variable variables.

For each feature, state syntax coverage, exact semantic requirements,
implementation complexity, and tests. Parsing support alone does not
qualify as semantic support.

## 7. WordPress PoC design

Create `docs/architecture/POC-DESIGN.md` describing a realistic plugin
fixture with: - namespaced class and properties; - constructor and
multiple methods; - native WordPress function call; - action and filter
callbacks; - filter return-value modification; - callback removal; -
exception path; - compilation and eventual SPB execution.

Define source fixture, expected behavior, test setup, and acceptance
criteria. Do not implement it yet.

## 8. Test strategy

Create `docs/architecture/TEST-STRATEGY.md` covering parser, analyzer,
IR, bytecode, package, signature, VM, PHP semantics, bridge, WordPress
integration, fuzzing, and benchmarks.

The matrix must include PHP 8.0, 8.1, 8.2, 8.3, 8.4, and 8.5.
Distinguish compiler host PHP, target PHP semantics, and runtime PHP.

## 9. Required deliverables

Create: - `docs/architecture/ARCHITECTURE-AUDIT.md` -
`docs/architecture/PHP-SUBSET.md` - `docs/architecture/POC-DESIGN.md` -
`docs/architecture/TEST-STRATEGY.md` -
`docs/architecture/ADR/ADR-*.md` - `docs/IMPLEMENTATION-STATUS.md`

Status must identify current phase, completed/pending tasks, approved
decisions, unresolved issues, risks, tested PHP versions, and next
action.

## 10. Stop condition

Do not implement compiler or runtime code. Finish with an evidence-based
audit report and proposed decisions. Stop and wait for review before
Phase 1.
