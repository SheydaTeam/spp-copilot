# SPB Signing Workflow

ADR-002 defines the canonical signing transcript and 82-byte SIGN envelope.
Signing uses an explicit `Spp\Package\PackageSignerInterface`; the package
format implementation does not hold private keys or production signing state.

Ephemeral test keys may be used only in tests.
