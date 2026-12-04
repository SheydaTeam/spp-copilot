# ADR-006: PHP Subset and Semantic Contracts

- **Status:** Proposed
- **Decision:** Pending approval

## Context

The compiler must accept only a documented subset and future VM semantics must
match the subset.

## Problem

The repository has no PHP subset or exact semantic contract.

## Options

1. Conservative MVP subset with scalar functions and basic control flow.
2. Broad PHP subset based on parser support.
3. Compile arbitrary PHP to VM bytecode.

## Recommendation

Use the conservative subset in `docs/architecture/PHP-SUBSET.md`. Unsupported
constructs must fail with source diagnostics; parser support alone is never
semantic support.

## Consequences

Many PHP programs require adaptation or deferred support, but the MVP is
verifiable and bounded.

## Security implications

Dynamic execution, `eval()`, source includes, reflection, and variable variables
must remain outside the protected subset.

## Performance implications

A narrow subset permits a smaller VM and stricter static verification.

## Compatibility implications

The contract must distinguish compiler host syntax and runtime target semantics
across PHP 8.0-8.5.
