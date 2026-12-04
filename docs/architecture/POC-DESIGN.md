# WordPress Proof-of-Concept Design

Status: **Design only; do not implement in Phase 0 or Phase 1**.

## Fixture

Create a small plugin fixture named `spp-architecture-poc` with this source:

```text
spp-architecture-poc.php
includes/
  Plugin.php
  Admin.php
  Helper.php
assets/admin.css
```

### `spp-architecture-poc.php`

- Namespaced plugin entry file.
- Registers activation/deactivation hooks.
- Instantiates `SppArchitecturePoc\Plugin`.
- Preserves plugin metadata and asset paths.

### `includes/Plugin.php`

- Namespaced class with constructor.
- Holds a typed configuration property and a static hook registration counter.
- Registers one action and two filters.
- Calls a native WordPress function from each supported path.
- Implements activation and deactivation behavior.

### `includes/Admin.php`

- Renders a diagnostic admin page.
- Shows initialization state and callback execution count.
- Uses only allowlisted WordPress APIs.

### `includes/Helper.php`

- Provides scalar helper methods.
- Throws a controlled exception path.
- Demonstrates exception catch/finally behavior.

## Required source behavior

- An action callback adds a diagnostic option.
- A filter callback appends `-protected` only when the input is a string.
- Removing the filter callback removes exactly that callback.
- A second callback remains registered.
- A native exception is converted to a VM exception and returned through the
  plugin's controlled error path.
- Callback invocation works for named VM methods and closures if those
  constructs are approved by the relevant bridge ADR.

## Compilation and execution

Each PHP source unit is compiled independently and generates one SPB plus one
Bootstrap. The fixture must use the approved Build API once it exists.

The protected entry point must load the shared product Runtime once and execute
verified SPBs without `eval()` or native PHP source execution.

## Test setup

- Run against WordPress versions compatible with PHP 8.0 through 8.5.
- Enable `WP_DEBUG`.
- Capture PHP error logs.
- Test activation, frontend request, admin request, deactivation, and repeated
  request inclusion.
- Verify callback removal and filter return values.

## Acceptance criteria

1. The unprotected baseline passes.
2. Every source PHP file produces one corresponding SPB and Bootstrap.
3. The protected plugin activates and initializes.
4. Native WordPress calls execute.
5. Filter return values match baseline behavior.
6. Callback removal leaves unrelated callbacks intact.
7. Exception handling matches baseline.
8. Invalid packages cannot execute.
9. Repeated inclusion is idempotent.
10. PHP 8.0 through 8.5 results are reported as passed or not tested.
