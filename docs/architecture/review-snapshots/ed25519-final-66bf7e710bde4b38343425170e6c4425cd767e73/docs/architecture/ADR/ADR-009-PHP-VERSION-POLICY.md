# ADR-009: PHP 8.0-8.5 Compatibility Policy

- **Status:** Proposed
- **Decision:** Pending approval

## Context

The product must support PHP 8.0 through 8.5, with the Runtime source itself
parseable on PHP 8.0. Supported PHP environments are 64-bit only:
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.
The version range does not imply support for both integer widths.
This architecture condition is separately maintainer-approved in
`CUSTOM-ED25519-ARCHITECTURE-DECISIONS.md`; its approval does not change this
ADR's status.

## Problem

No CI policy, host matrix, or feature-deprecation policy exists.

## Options

1. One runtime implementation targeting PHP 8.0 syntax and tested on all versions.
2. Version-specific runtime distributions.
3. Runtime syntax polyfills with dynamic feature detection.

## Recommendation

Use option 1 initially: PHP 8.0-compatible Runtime syntax, explicit feature
avoidance, and a CI matrix for all six versions. Separate compiler host and
target semantics in test reports. Run compatibility checks on 64-bit PHP
builds and record `PHP_INT_SIZE`, OS, and architecture.

## Consequences

Compiler output cannot rely on PHP syntax or engine behavior newer than 8.0
unless that behavior is intentionally emulated or rejected.

The 64-bit-only architecture policy applies to the custom cryptographic
component wherever it executes and to every future customer Runtime that
includes it. A future Runtime must check `PHP_INT_SIZE === 8` before
protected-package processing; it must not attempt a 32-bit fallback.

## Security implications

Dynamic version branching must not bypass package verification or VM bounds.

## Performance implications

Avoid version-specific forked Runtime distributions unless measured.

## Compatibility implications

PHP 8.4 and 8.5 language changes require explicit tests even if Runtime syntax
remains compatible.
