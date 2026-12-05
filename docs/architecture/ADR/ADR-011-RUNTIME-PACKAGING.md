# ADR-011: Runtime Packaging and Autoloading

- **Status:** Proposed
- **Decision:** Pending approval

## Context

The Runtime must execute locally and must not require Composer on customer
hosting. It supports PHP 8.0--8.5 on 64-bit PHP only:
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.

## Problem

No Runtime file layout or autoload strategy exists.

## Options

1. Single hand-authored Runtime entry file.
2. Small Runtime files loaded explicitly.
3. Product-specific generated bundles.

## Recommendation

Ship an explicit, documented Runtime distribution with one public loader entry
point and no Composer autoloader. Bootstraps must load that entry once and call
only approved loader interfaces.

## Consequences

The Runtime distribution must have a stable manifest and PHP 8.0-compatible
syntax. Its future preflight must check architecture in the PHP SAPI that
executes the protected product before package loading or protected execution.

## Security implications

The loader must validate package paths and prevent arbitrary file inclusion.

## Performance implications

Explicit loading is predictable and avoids framework autoloader overhead.

## Compatibility implications

Runtime layout must be independent of customer directory names and WordPress
plugin structure.
