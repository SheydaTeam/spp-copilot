# SPB 1.0 Package Format

SPB packages use the accepted ADR-001 header and directory layout and the
accepted ADR-014 META payload. The format is uncompressed and unencrypted.

The package reader and inspector expose only structural, untrusted package
data. Signature verification is a separate later-stage operation.

Implementation classes:

- `Spp\Package\SpbContainer`
- `Spp\Package\SpbBuilder`
- `Spp\Package\PackageReader`
- `Spp\Package\PackageInspector`
