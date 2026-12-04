# SPP — Multi-Product Runtime Coexistence Audit

## Objective

Audit the current SPP implementation to determine whether multiple independently protected WordPress products can safely coexist and execute within the same WordPress installation and the same PHP request.

This is an architecture and implementation audit.

Do not modify code.
Do not implement fixes.
Do not change the approved Phase 6 artifact contract.
Do not start Phase 8.

The goal is to identify real conflicts, compatibility limitations, and isolation requirements.

## 1. Review the Current Implementation

Inspect:

- `docs/TRD.md`
- `docs/BYTECODE-SPEC.md`
- `docs/RUNTIME-SPEC.md`
- all approved ADRs;
- Phase 4 Runtime and VM;
- Phase 5 Native Bridge;
- Phase 6 Build API;
- `docs/build/PROTECTED-PHP-ARTIFACT.md`;
- `docs/runtime/PROTECTED-ARTIFACT-LOADER.md`;
- generated Bootstrap templates;
- Runtime bundle implementation;
- all existing tests.

Inspect actual source code rather than relying exclusively on documentation.

## 2. Simulate Multiple Products

Analyze at least these scenarios:

### Scenario A: Two products with identical Runtime versions

- Product A has its own Runtime bundle and SPB packages.
- Product B has its own Runtime bundle and SPB packages.
- Both products are activated.
- Both products execute during the same WordPress request.

### Scenario B: Two products with different Runtime versions

- Product A uses Runtime version X.
- Product B uses Runtime version Y.
- Both products execute during the same request.

### Scenario C: Shared Runtime, separate VM instances

- Runtime code is loaded once.
- Product A and Product B each have independent VM instances.

### Scenario D: Different loading orders

Test and analyze:

- Product A loads before Product B.
- Product B loads before Product A.
- Both are loaded through WordPress hooks.
- One product is loaded repeatedly.
- Both products load during frontend and admin requests.

## 3. Audit PHP Global Namespace Collisions

Inspect all Runtime definitions for:

- classes;
- interfaces;
- traits;
- enums;
- functions;
- constants;
- global variables;
- autoloaders;
- error handlers;
- exception handlers;
- registered shutdown functions.

Determine whether separate Runtime distributions can define identical PHP symbols in the same request.

Specifically inspect:

- `require`;
- `require_once`;
- `class_exists`;
- `interface_exists`;
- `function_exists`;
- `defined`;
- autoload registration.

Do not assume `require_once` isolates files loaded from different product directories.

Provide concrete source references for every identified conflict.

## 4. Audit Runtime Version Compatibility

Determine:

- how Runtime version is represented;
- how SPB declares its required Runtime version;
- how the Bootstrap identifies the Runtime;
- whether different products can require different Runtime versions;
- whether the first loaded Runtime can accidentally affect subsequent products;
- whether incompatible Runtime versions are detected before module execution.

Test the actual compatibility checks.

Do not assume semantic versioning alone guarantees runtime compatibility.

## 5. Audit VM and Module Isolation

For each product, inspect whether the following state is independent:

- VM instance;
- operand stack;
- call frames;
- local variables;
- global variables;
- constants;
- symbol table;
- class and function registry;
- module registry;
- imported functions;
- imported classes;
- object instances;
- static properties;
- exception state;
- execution context;
- caches;
- source mappings;
- diagnostics.

Identify every shared mutable structure.

For each shared structure, determine whether sharing is intentional, safe, and documented.

Test whether Product A can read or modify Product B's VM state or module data.

## 6. Audit Native Bridge and WordPress Integration

Inspect:

- WordPress hook registration;
- action and filter callbacks;
- callback identity;
- callback removal;
- closures;
- object callbacks;
- static callbacks;
- Native Bridge imports;
- exported functions;
- exported classes;
- module handle lifecycle.

Verify that Product A cannot accidentally unregister or overwrite Product B's callbacks.

Verify that two products using the same WordPress hook names remain independent.

## 7. Audit Cache and Persistent State

Inspect:

- static caches;
- global caches;
- WordPress object cache usage;
- transients;
- runtime-level registries;
- file-based caches;
- package caches;
- module initialization state.

Determine whether cache keys are namespaced by product identity and package identity.

Check for collisions between products with identical module names or SPB filenames.

## 8. Required Tests

Design and, where possible, execute tests for:

1. Two products with identical Runtime versions.
2. Two products with different compatible Runtime versions.
3. Two products with incompatible Runtime versions.
4. Both products loaded in one PHP request.
5. Both products registering callbacks on the same WordPress hook.
6. Removing one product's callback without affecting the other.
7. Same class and function names in separate protected modules.
8. Same module names in separate products.
9. Loading products in different orders.
10. Repeated Bootstrap inclusion.
11. Independent VM state.
12. Independent caches.
13. Package verification for both products.
14. Failure of one product without corrupting the other product's Runtime state.

Use actual Runtime and generated artifacts where possible.

If a test cannot be executed, mark it as NOT TESTED and explain why.

## 9. Architecture Recommendation

Based on actual findings, evaluate:

- one shared Runtime implementation per PHP request;
- per-product Runtime distributions with a shared compatibility layer;
- versioned Runtime namespaces;
- Runtime compatibility negotiation;
- independent VM instances;
- explicit product/module identity;
- per-product cache namespaces;
- controlled failure for incompatible Runtime versions.

Do not assume one architecture is automatically best.

Compare the alternatives based on:

- compatibility;
- isolation;
- security;
- performance;
- backward compatibility;
- deployment complexity;
- WordPress integration;
- PHP 8.0–8.5 support.

Provide a recommended architecture and explain why.

Do not implement it.

## 10. Deliverables

Create:

- `docs/architecture/MULTI-PRODUCT-COEXISTENCE-AUDIT.md`
- `docs/architecture/RUNTIME-ISOLATION-REQUIREMENTS.md`
- `docs/architecture/RUNTIME-VERSION-COMPATIBILITY.md`
- `docs/architecture/MULTI-PRODUCT-TEST-PLAN.md`

Update:

- `docs/IMPLEMENTATION-STATUS.md`

## 11. Final Report

Provide:

- whether two protected products currently coexist safely;
- actual conflicting PHP symbols, if any;
- Runtime version compatibility findings;
- VM isolation findings;
- Native Bridge and callback findings;
- cache isolation findings;
- executed test results;
- untested scenarios;
- recommended architecture;
- required changes before production release.

Set exactly one status:

- `SAFE`
- `SAFE_WITH_LIMITATIONS`
- `UNSAFE`
- `NOT_VERIFIED`

Do not claim `SAFE` unless actual multi-product tests support that conclusion.

Stop after the audit and wait for approval.