# ADR-009: PHP 8.0-8.5 Compatibility Policy

- **Status:** Proposed
- **Decision:** Pending approval

## Context

The product must support PHP 8.0 through 8.5, with the Runtime source itself
parseable on PHP 8.0.

## Problem

No CI policy, host matrix, or feature-deprecation policy exists.

## Options

1. One runtime implementation targeting PHP 8.0 syntax and tested on all versions.
2. Version-specific runtime distributions.
3. Runtime syntax polyfills with dynamic feature detection.

## Recommendation

Use option 1 initially: PHP 8.0-compatible Runtime syntax, explicit feature
avoidance, and a CI matrix for all six versions. Separate compiler host and
target semantics in test reports.

## Consequences

Compiler output cannot rely on PHP syntax or engine behavior newer than 8.0
unless that behavior is intentionally emulated or rejected.

## Security implications

Dynamic version branching must not bypass package verification or VM bounds.

## Performance implications

Avoid version-specific forked Runtime distributions unless measured.

## Compatibility implications

PHP 8.4 and 8.5 language changes require explicit tests even if Runtime syntax
remains compatible.
