# SPB Key Management Boundary

Private signing keys remain outside this package-format implementation.
The Builder accepts signatures only through `PackageSignerInterface`; it does
not generate, read, store, or expose private Ed25519 keys.

Tests use ephemeral keypairs only. Production signing infrastructure and
Runtime trust-ring custody remain separate, as specified by ADR-003 and
ADR-004. No custom public-key validator or Trust Ring integration is present.
