# SPB Validation Errors

Malformed containers throw `Spp\Package\InvalidSpbException` with a stable
diagnostic code. The native-Sodium boundary throws
`Spp\Package\NativeSodiumPreflightException` for unsupported architecture or
missing native Sodium.

Structural parsing never returns a verified or trusted package state.
