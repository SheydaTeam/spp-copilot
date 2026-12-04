# ADR-010: Compiler Dependencies

- **Status:** Proposed
- **Decision:** Pending approval

## Context

Compiler dependencies affect build reproducibility and whether customer hosting
still requires forbidden tooling.

## Problem

No parser, IR, or cryptography dependency policy is defined.

## Options

1. Composer-managed build-only dependencies.
2. Self-contained compiler with no Composer runtime.
3. System libraries and binaries.

## Recommendation

Composer may be used only for build-time tooling if explicitly locked and
reproducibly pinned. The generated Runtime and customer package must not
require Composer or shell access.

## Consequences

Build environments gain dependency setup requirements, while customer installs
remain dependency-free.

## Security implications

Build dependencies require integrity review, lockfiles, and supply-chain
checks. System shell dependencies are discouraged.

## Performance implications

Parser and cryptography dependencies affect build latency, not customer runtime
latency.

## Compatibility implications

Build PHP may differ from target PHP, but the build must emit target-neutral
contracts for PHP 8.0-8.5.
