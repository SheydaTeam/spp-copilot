# ADR-001: SPB Header and Section Directory

- **Status:** Proposed
- **Decision:** Pending approval

## Context

SPB is a proprietary package container used by the compiler and pure-PHP runtime.
No header or directory specification is present in the repository.

## Problem

Implementations need a stable, bounded layout that supports format validation,
compatibility checks, and verified section offsets.

## Options

1. Fixed-width header plus fixed-size directory entries.
2. TLV header with a count and offset map.
3. JSON metadata followed by binary sections.

## Recommendation

Use a fixed-width header and fixed-size directory entries to minimize parser
complexity and make every package length checkable before allocation.
Record all integer widths, endianness, section identifiers, offsets, lengths,
alignment, and truncation rules in the final specification.

## Consequences

The format is strict and easy to verify but requires explicit migration/version
fields. JSON metadata is deferred.

## Security implications

Reject unknown sizes, overlapping sections, unbounded counts, integer overflow,
and offsets outside the package.

## Performance implications

Fixed-width parsing is predictable and can be completed with bounded reads.

## Compatibility implications

The layout must define Runtime compatibility independently of SPB format
version and must parse in PHP 8.0.
