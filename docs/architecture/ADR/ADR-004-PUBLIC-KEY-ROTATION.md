# ADR-004: Public-Key Distribution and Rotation

- **Status:** Proposed
- **Decision:** Pending approval

## Context

SPB verification requires trust in a public key while private signing keys remain
outside customer installs.

## Problem

No public-key format, trust anchor, or rotation protocol is defined.

## Options

1. Embed one product public key in each Runtime distribution.
2. Ship signed key metadata with strict key IDs and overlap periods.
3. Centralize trust in a host-level key supplied by hosting operators.

## Recommendation

Embed one or more versioned public keys in the product Runtime distribution,
with key IDs in packages and a documented overlap period. Do not fetch trust
material at runtime and do not couple this to licensing.

## Consequences

Rotation requires rebuilding signed packages or deliberately retaining old
public keys for compatibility.

## Security implications

Public keys are authenticability anchors, but an embedded key only as secure as
the distribution channel and build/release process.

## Performance implications

Key lookup must be small and bounded.

## Compatibility implications

Unknown key IDs must fail closed. Old runtime and package combinations require
explicit compatibility matrices.
