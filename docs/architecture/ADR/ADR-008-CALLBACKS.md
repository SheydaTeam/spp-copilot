# ADR-008: Callback Identity and Lifecycle

- **Status:** Proposed
- **Decision:** Pending approval

## Context

WordPress action/filter callbacks must remain removable and must not collide
across modules or products.

## Problem

VM callables are not PHP-native identities, and callback removal needs stable
identity.

## Options

1. Register closures that capture module and callable IDs.
2. Register stable synthetic callable strings.
3. Maintain a callback registry and dispatch by opaque handle.

## Recommendation

Use opaque VM callback handles backed by a per-module callback registry.
WordPress receives a closure or stable object callback that dispatches only to
the registered module handle. Removal deletes exactly that handle.

## Consequences

Closure/object support depends on WordPress and the VM callable model. Callback
handles must survive until explicit removal or module teardown.

## Security implications

A callback must not invoke arbitrary VM functions or callback handles from
another module.

## Performance implications

The bridge introduces an indirection per callback invocation.

## Compatibility implications

The implementation must support PHP 8.0 closure and object callback behavior
consistently.
