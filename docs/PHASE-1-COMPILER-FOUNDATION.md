# Phase 1 --- PHP Subset Analyzer & Compiler Foundation

## Role

Implement the compiler foundation for SPP. The result must parse PHP,
validate the explicitly supported subset, and transform accepted AST
nodes into a parser-independent Intermediate Representation (IR). Do not
implement bytecode generation or the VM in this phase.

## 1. Mandatory preliminary review

Read all original specifications, Phase 0 deliverables, approved ADRs,
and `docs/IMPLEMENTATION-STATUS.md`. Inspect current code and tests. If
a blocking decision is unresolved, stop and propose an ADR rather than
guessing.

## 2. Fixed constraints

-   Customer/runtime PHP: 8.0--8.5.
-   Runtime source remains PHP 8.0-compatible.
-   Compiler may use Composer development dependencies.
-   No Composer requirement on customer hosting.
-   No proprietary extension or binary loader.
-   No `eval()`, source execution, or regex-based PHP parsing.
-   راست‌چین owns licensing; do not add license functionality.

## 3. Components

Implement only what the approved architecture requires: - source loading
and source locations; - PHP parser adapter using the approved
`nikic/PHP-Parser` version; - AST normalization; - centralized feature
registry; - recursive compatibility analyzer; - diagnostics and
compilation exceptions; - initial IR node model; - AST-to-IR
transformer; - IR validator; - unit and compatibility tests.

Keep parser AST objects out of IR. Do not use arbitrary AST objects or
opaque generic arrays as the IR model.

## 4. Parser behavior

-   Parse source without executing it.
-   Preserve file, line, and column information where available.
-   Handle multiple namespaces and imports.
-   Distinguish syntax errors, unsupported syntax, unsupported
    semantics, invalid declarations, and internal errors.
-   Use explicit source-language version policy.
-   Never use `include`, `require`, or `eval()` to inspect source files.

## 5. Feature registry and analyzer

Each feature definition must include stable ID, status
(SUPPORTED/LIMITED/UNSUPPORTED/DEFERRED), syntax forms, semantic
constraints, PHP version considerations, implementation dependencies,
and test references.

The analyzer must recursively inspect declarations, expressions,
statements, types, closures, calls, and dynamic constructs.

A feature is supported only if its semantics can be represented
faithfully by the approved IR and future VM. Unsupported constructs must
produce actionable diagnostics. Collect multiple diagnostics where safe.

## 6. Initial IR

Implement nodes only for approved features. Candidate groups: - Program,
Module, Namespace, Import, Constant; - Function, Class, Interface,
Trait; - Method, Property, Parameter, Type; - Literal, Variable,
Assignment, Binary/Unary operation; - Function/method/static call; -
Object creation, property access; - Array creation/access; - If, loops,
switch/match where approved; - Return, Throw, Try/Catch/Finally; -
Closure/Arrow function where approved.

Every node must define fields, child relationships, type constraints,
validation, and source location.

IR must be deterministic and suitable for future bytecode generation.

## 7. AST-to-IR transformation

Pipeline:
`Source → Parser → AST → Compatibility Analysis → Validated AST → Transformer → IR → IR Validator`

Every supported AST construct needs an explicit transformer. Preserve
namespace/import resolution, source locations, operator precedence,
evaluation order, and relevant declaration metadata. Reject unsupported
nodes.

## 8. Semantic accuracy

Do not approximate: - variable scope; - namespace and import
resolution; - inheritance and trait composition; - visibility and static
behavior; - parameter defaults and named arguments, if supported; -
array key coercion and ordering; - truthiness and comparisons; -
evaluation order; - type declarations; - exceptions; - closure capture
semantics.

If exact semantics are not implemented, reject the construct and
document why.

## 9. Diagnostics

A diagnostic must include code, severity, message, source file,
line/column range where possible, feature ID, explanation, and optional
suggested correction.

Do not expose internal stack traces as normal diagnostics.

## 10. Tests

Add tests for parser success/failure, namespaces, imports, feature
statuses, nested AST analysis, limited-feature rejection, multiple
diagnostics, IR construction/validation, source-location preservation,
deterministic serialization, and each transformer.

Add differential fixtures to compare expected native PHP behavior with
the IR contract. Run tests on PHP 8.0--8.5.

## 11. Documentation

Create/update: - `docs/compiler/COMPILER-ARCHITECTURE.md` -
`docs/compiler/FEATURE-REGISTRY.md` - `docs/compiler/IR-SPEC.md` -
`docs/compiler/AST-TRANSFORMATION.md` - `docs/compiler/DIAGNOSTICS.md` -
`docs/IMPLEMENTATION-STATUS.md`

Document actual implementation, not intended future behavior.

## 12. Acceptance criteria

Phase 1 is complete only when: 1. source parses reliably; 2. supported
features are centrally registered; 3. unsupported/deferred constructs
are rejected; 4. analyzer recursively validates AST; 5. initial IR is
implemented and parser-independent; 6. transformation and IR validation
work; 7. diagnostics are actionable; 8. tests cover every implemented
feature; 9. CI passes on PHP 8.0--8.5; 10. no bytecode generator or VM
has been prematurely implemented.

Stop after Phase 1 and report evidence, test commands, versions,
limitations, and remaining work.
