# Phase 5 --- Native PHP Bridge & WordPress Integration

## Role

Implement the controlled bridge between SPP VM execution and the native
PHP/WordPress environment.

The VM must execute protected logic while relying on the real WordPress
runtime for WordPress APIs. Do not attempt to virtualize WordPress
itself.

## 1. Mandatory review

Read the approved Native Bridge ADRs, import descriptor specification,
VM implementation, PoC design, and implementation status. Confirm the VM
can execute local functions/classes and handle exceptions before bridge
work begins.

## 2. Objectives

Implement: - native import descriptor reader and validator; - function
resolver and dispatcher; - class construction and method dispatch; -
property and constant access according to policy; - callable adapter; -
closure wrapper; - callback identity registry; - exception
translation; - WordPress integration adapter; - integration tests using
a real WordPress test environment.

## 3. Import security

Only symbols explicitly declared in the package import table may be
invoked through the bridge.

Requirements: - validate import kind and call mode; - avoid arbitrary
dynamic invocation based on package-controlled names; - preserve
argument order and count; - preserve return values; - handle missing
symbols deterministically; - define visibility and static-call rules; -
define allowed property access; - prevent accidental exposure of
internal runtime classes.

Do not add a generic unrestricted PHP execution function.

## 4. Callable and callback model

Design a stable representation for VM callables that can be passed to
native PHP APIs.

Callback wrapper requirements: - preserve callable identity across
registration and removal; - preserve closure captures according to the
approved subset; - forward arguments in the correct order; - honor
accepted argument counts; - preserve filter return values; - maintain
references for the correct request lifecycle; - release callback
registry entries when no longer needed.

The same logical callback must map to the same native callable identity
for the lifetime required by WordPress.

## 5. Required WordPress APIs

Implement and test: - `add_action()` - `add_filter()` -
`remove_action()` - `remove_filter()`

Test: - named VM method callbacks; - supported closures; - priority; -
accepted argument count; - multiple callbacks; - same callback
registered more than once where WordPress semantics permit; - callback
removal with matching priority; - filter argument and return-value
propagation; - callbacks registered during hooks; - callback cleanup at
request end.

Do not claim WordPress compatibility based on registration tests alone.

## 6. Native PHP interoperability

Add controlled support for: - approved native functions; - approved
native classes; - object construction; - method calls; - property
access; - constants; - Throwable propagation.

Document limitations around references, variadics, magic methods,
reflection, generators, and callable edge cases.

## 7. WordPress integration test environment

Use the project's approved WordPress test setup. If no test environment
exists, propose a minimal reproducible setup and document prerequisites.

Add representative integration fixtures for: - plugin bootstrap; -
WordPress hooks; - filters; - options API; - representative WooCommerce
integration; - representative Elementor integration only if dependencies
and test environment are available.

Do not make the core bridge depend on WooCommerce or Elementor.

## 8. Tests

Test callback identity explicitly. Include a regression test that
registers a protected callback, removes it using the same logical
callback and priority, triggers the hook, and proves it no longer runs.

Test argument forwarding, return values, exceptions, missing symbols,
import rejection, and object interoperability.

Run on PHP 8.0--8.5.

## 9. Documentation

Create/update: - `docs/bridge/NATIVE-IMPORTS.md` -
`docs/bridge/CALLABLE-MODEL.md` - `docs/bridge/WORDPRESS-HOOKS.md` -
`docs/bridge/COMPATIBILITY-LIMITATIONS.md` -
`docs/IMPLEMENTATION-STATUS.md`

## 10. Acceptance criteria

Phase 5 is complete only when: 1. declared native imports work; 2.
undeclared imports are rejected; 3. callback identity is stable; 4.
add/remove action and filter behavior matches WordPress; 5. argument
counts and filter returns are correct; 6. exception mapping is
deterministic; 7. representative WordPress integration tests pass; 8.
PHP 8.0--8.5 matrix passes; 9. bridge limitations are documented.

Stop after Phase 5.
