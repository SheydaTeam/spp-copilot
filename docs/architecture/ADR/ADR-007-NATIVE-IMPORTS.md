# ADR-007: Native Import Descriptors and Symbol Resolution

- **Status:** Proposed
- **Decision:** Pending approval

## Context

Protected code must call native PHP and WordPress APIs through a controlled
bridge.

## Problem

No import format or symbol resolution policy exists.

## Options

1. Name-based native calls resolved at runtime.
2. Static descriptors with canonical module/function IDs.
3. Compiler-generated allowlist plus runtime reflection.

## Recommendation

Use static descriptors with canonical native symbol IDs, argument/return
contracts, and an allowlist. Resolution must occur before execution and reject
unknown or ambiguous symbols.

## Consequences

Native API wrappers require explicit maintenance for supported WordPress/PHP
versions.

## Security implications

Reject arbitrary callable strings and descriptor confusion; never expose generic
`call_user_func`-style imports.

## Performance implications

Descriptor lookup can be cached per VM instance or immutable package metadata.

## Compatibility implications

Symbol names can vary by PHP/WordPress capability; descriptor resolution must
report unsupported environments explicitly.
