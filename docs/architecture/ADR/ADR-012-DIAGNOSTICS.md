# ADR-012: Diagnostics and Source Maps

- **Status:** Proposed
- **Decision:** Pending approval

## Context

Compiler and Runtime errors need source locations and reproducible diagnostic
codes.

## Problem

No diagnostic schema or source-map format exists.

## Options

1. Compiler-only text diagnostics.
2. Structured JSON diagnostics with source spans.
3. Binary source maps embedded in SPB.

## Recommendation

Define stable machine-readable diagnostics with code, severity, source unit,
span, message, and optional hints. Emit source maps in build metadata, not as
an executable requirement.

## Consequences

Web and CLI consumers require a shared schema, while Runtime diagnostics remain
bounded.

## Security implications

Customer-facing errors must not expose private signing material or sensitive
source text. Debug source maps stay in build artifacts.

## Performance implications

Diagnostic collection should be bounded and source maps excluded from normal
Runtime execution.

## Compatibility implications

The JSON schema must be stable and independent of PHP version.
