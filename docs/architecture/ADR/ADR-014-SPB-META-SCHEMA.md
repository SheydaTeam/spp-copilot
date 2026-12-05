# ADR-014: SPB `META` Payload Schema

- **Status:** Accepted
- **Decision:** Current revised specification approved by the maintainer on
  2026-12-05, including three-component version tuples, the canonical Compiler
  Build Manifest and deterministic `compiler_build_id`, corrected CBM and
  148-byte `META` golden fixtures, TLV encoding, validation, compatibility,
  and reader requirements
- **Date:** 2026-12-04
- **Maintainer approval:** 2026-12-05
- **Scope:** Binary encoding, identity semantics, compiler build identity,
  compatibility fields, and feature identifiers for the SPB 1.0 `META` section

## Context

`BYTECODE-SPEC.md` §5 requires product/package identity, format and profile
versions, runtime/PHP compatibility ranges, compiler/build identity, required
features, and section directory/profile metadata. ADR-001 places product and
compatibility metadata outside the fixed header. The section directory
already exists in the outer container and is covered by ADR-002's accepted
signature transcript, so duplicating it in `META` would create inconsistent
copies.

The maintainer requested three-component version tuples for format, profile,
and PHP fields, and a deterministic derivation for `compiler_build_id`. This
revision defines those changes and updates the wire lengths and golden
fixtures. It is not an implementation authorization. Encryption remains
disabled; no encryption fields are defined here.

## Decision

Encode `META` as a 20-byte header followed by sorted type-length-value (TLV)
records. All integers are unsigned big-endian. `META` is limited to 4,096
bytes including its header.

### Header

| Offset | Width | Field | Required value/rule |
|---:|---:|---|---|
| 0 | 8 bytes | Magic | ASCII `SPBMETA1` |
| 8 | 2 bytes | Schema major | `1` |
| 10 | 2 bytes | Schema minor | `0` for schema 1.0 |
| 12 | 4 bytes | Total length | Exact size of the `META` payload, including header |
| 16 | 2 bytes | Field count | Number of TLV records |
| 18 | 2 bytes | Reserved | Zero |

Schema major versions other than 1 are rejected. An implementation may accept
a higher minor version only when all known field definitions and semantics
remain unchanged and every unknown field is non-critical. Unknown critical
fields are always rejected. Schema 1.x must not alter or repurpose an
existing field identifier or its meaning.

### TLV records

Each record is `u16be(tag) || u16be(length) || value[length]`. The tag's high
bit marks a critical field; the remaining 15 bits are the field ID. Records
are ordered by their complete numeric tag in strictly ascending order. A
field ID may appear only once. The field count and total length must match the
actual records exactly; no trailing bytes are permitted.

All known fields below are critical and mandatory, and must occur exactly
once with the specified tag and length. Unknown critical fields are rejected.
Unknown non-critical fields may be skipped only if the schema version is
supported and the known field semantics remain unchanged. At most 64 TLV
records are permitted.

| Tag | Field | Value length | Presence | Value encoding and validation |
|---:|---|---:|---|---|
| `0x8001` | `product_id` | 1-64 bytes | Required, critical | ASCII matching `^[a-z0-9][a-z0-9._-]{0,63}$` |
| `0x8002` | `package_id` | 16 bytes | Required, critical | UUIDv4 per RFC 9562 byte order; version and variant bits must be valid |
| `0x8003` | `spb_format_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch; SPB 1.0 header match rules below |
| `0x8004` | `bytecode_profile_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch; profile 1.0.0 is defined by ADR-013 |
| `0x8005` | `min_runtime_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch |
| `0x8006` | `max_runtime_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch |
| `0x8007` | `min_php_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch |
| `0x8008` | `max_php_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch |
| `0x8009` | `compiler_version` | 6 bytes | Required, critical | Three `u16be` components: major, minor, patch |
| `0x800A` | `compiler_build_id` | 16 bytes | Required, critical | First 16 bytes of the domain-separated SHA-256 compiler-build-manifest digest |
| `0x800B` | `required_feature_ids` | 2-130 bytes | Required, critical | `u16be(count)` followed by `count` sorted, unique `u16be` identifiers |

All three-component versions use exactly six bytes: `u16be(major) ||
u16be(minor) || u16be(patch)`. Components are unsigned integers. Version
tuples are compared numerically and inclusively. Each minimum must be less
than or equal to its maximum.

For SPB 1.0, `spb_format_version` must be `1.0.0`: its major and minor must
match the outer header's `1.0`, and its patch component must be zero because
the SPB 1.0 header has no patch field. `bytecode_profile_version` must match
the profile supported by the Runtime; the initial value is `1.0.0` as defined
by ADR-013.

PHP ranges are compared as full major/minor/patch tuples. To declare the
initial supported range of PHP 8.0 through 8.5, encode minimum `8.0.0` and
maximum `8.5.65535`; the maximum patch value is the inclusive upper bound for
all patch values representable in that major/minor series. A Runtime rejects
a package when its PHP version falls outside the declared range or outside
the product's supported PHP versions.

The `required_feature_ids` value contains a `u16be` count from 0 through 64,
followed by that many `u16be` IDs in strictly ascending order. Until IDs are
formally assigned in the centrally maintained feature registry, the count
must be zero. Once assigned, IDs are permanent and must never be reassigned
or reused. A reader rejects an unknown required ID.

### Identity semantics

- `product_id` identifies the product namespace and remains stable across
  product releases.
- `package_id` is a UUIDv4 that uniquely identifies one specific SPB package
  artifact. The build system must never reuse a package ID for a different
  artifact. Reproducing the same artifact requires preserving its package ID.
- `compiler_build_id` identifies the compiler build, not the product build.
  It is a deterministic 16-byte identifier derived from the canonical
  compiler build manifest below and remains stable when reproducing that
  same compiler build.
- A separate product `build_id` is not required for SPB 1.0 because
  `package_id` already identifies the package artifact.

### Deterministic compiler build ID

Build the canonical compiler build manifest (CBM) as follows. Its bytes are
retained with build provenance but are not stored in `META`.

The CBM header is exactly 16 bytes:

| Offset | Width | Field | Value |
|---:|---:|---|---|
| 0 | 8 bytes | Magic | ASCII `SPPCBM1` followed by NUL |
| 8 | 2 bytes | Schema major | `1` |
| 10 | 2 bytes | Schema minor | `0` |
| 12 | 2 bytes | Field count | `5` |
| 14 | 2 bytes | Reserved | Zero |

The header is followed by five records in ascending field-ID order. Each
record is `u16be(field_id) || u32be(value_length) || value`; every field is
required exactly once and no trailing bytes are allowed. All CBM integers are
unsigned big-endian. The complete CBM must not exceed 65,536 bytes.

| Field ID | Field | Value encoding |
|---:|---|---|
| `0x0001` | Compiler version | Three `u16be` components: major, minor, patch |
| `0x0002` | Compiler source revision | One-byte VCS object-hash algorithm (`0x01` = Git SHA-1, `0x02` = Git SHA-256), followed by the full raw 20- or 32-byte commit object ID |
| `0x0003` | Dependency-lock inventory | `u16be(count)` followed by sorted entries: `u16be(path_length) || path_ascii || SHA256(exact_file_bytes)` |
| `0x0004` | Build-configuration inventory | Same encoding as the dependency-lock inventory |
| `0x0005` | Toolchain versions | `u16be(count)` followed by entries sorted by tool name: `u16be(name_length) || name_ascii || u16be(version_length) || version_ascii` |

Inventory counts are bounded: 1-16 dependency-lock files, 1-64
build-configuration files, and 1-32 toolchain entries. Each path is 1-255
ASCII bytes, repository-relative, normalized with `/`, non-absolute, and
contains no `.` or `..` path components. Symlinks, duplicate paths, and
non-ASCII path bytes are rejected. Paths are sorted by raw ASCII byte order.
The inventory is exhaustive for the release build profile; it is not an
implicit directory walk.

Tool names match `[a-z0-9][a-z0-9._-]{0,63}`. Tool version strings are
1-64 printable ASCII bytes, with no whitespace. Tool names are unique and
sorted by raw ASCII byte order. The inventory includes every toolchain
component that can affect the compiler build, as enumerated by the
version-controlled release build profile.

The release build must use a clean source revision. It must not include
timestamps, wall-clock values, random values, hostnames, absolute paths,
filesystem metadata, or undeclared environment-dependent inputs in the CBM.
Any configuration or toolchain input that can affect the resulting compiler
build must be represented in the corresponding inventory.

Compute the field as:

```text
compiler_build_id = SHA-256(
    ASCII("SPP-COMPILER-BUILD-ID-V1") || 0x00 || canonical_CBM_bytes
)[0:16]
```

The digest is the standard 32-byte SHA-256 output; the stored ID is its first
16 bytes without further encoding or byte reversal.

#### Compiler build ID test vector

This fixture uses compiler version `1.2.3`, a Git SHA-1 source-revision
algorithm byte `01` followed by twenty `01` bytes, one lock file
`composer.lock` containing `fixture-lock-v1` followed by LF, one config file
`build/config.json` containing `{"deterministic":true}` followed by LF, and
tool versions `composer=2.8.0` and `php=8.3.6`.

The lock-file SHA-256 is
`36b9964bfced2054d1de53dd66eadaf6e5ec964fdea3289cfb664f6abd490952`.
The config-file SHA-256 is
`586fb1f20a9a89f6772e69f2ceca3b41b3cd2ef9c80d6c3a249ff92ee7301df6`.
The canonical CBM is 206 bytes:

```text
53505043424d310000010000000500000001000000060001000200030002000000150101010101010101010101010101010101010101010003000000310001000d636f6d706f7365722e6c6f636b36b9964bfced2054d1de53dd66eadaf6e5ec964fdea3289cfb664f6abd490952000400000035000100116275696c642f636f6e6669672e6a736f6e586fb1f20a9a89f6772e69f2ceca3b41b3cd2ef9c80d6c3a249ff92ee7301df600050000001f00020008636f6d706f7365720005322e382e3000037068700005382e332e36
```

The SHA-256 of the canonical CBM bytes alone is
`fd2f219f87ca967a86fec80b5faac72948e416f5e9b1930ae02c8151f332bcf5`.
The domain-separated SHA-256 of
`ASCII("SPP-COMPILER-BUILD-ID-V1") || 00 || canonical_CBM_bytes` is
`e952905694f02bc90a4df32e7f93dab020e8ec841069f80cc168df04229dc171`;
`compiler_build_id` is its first 16 bytes,
`e952905694f02bc90a4df32e7f93dab0`.

### Directory and profile information

The outer container remains the sole source of section-directory entries,
offsets, flags, and lengths. `META` does not duplicate those entries. Its
`spb_format_version` and `bytecode_profile_version` identify the container
and bytecode profile whose directory and section payloads are interpreted.
The section directory and `META` payload are authenticated through the
signature contract accepted in ADR-002.

### Reader behavior

The reader validates the `META` header, bounds, ordering, required fields,
version ranges, UUID format, and feature IDs without allocating based on
untrusted lengths beyond the 4,096-byte section limit. Parsed compatibility
fields remain untrusted until package signature verification succeeds. A
reader may reject an incompatible range earlier as a fail-closed
optimization, but must not execute bytecode or use metadata to relax security
checks before verifying the package.

## Golden `META` fixture

The following complete 148-byte payload uses `product_id=acme.spp`, a valid
UUIDv4, SPB/profile version `1.0.0`, runtime range `1.0.0` through `1.2.0`,
PHP range `8.0.0` through `8.5.65535`, compiler version `1.2.3`, the build ID
from the CBM vector above, and an empty required-feature list. Each line is
hexadecimal bytes in wire order:

```text
53 50 42 4d 45 54 41 31 00 01 00 00 00 00 00 94
00 0b 00 00
80 01 00 08 61 63 6d 65 2e 73 70 70
80 02 00 10 00 11 22 33 44 55 46 77 88 99 aa bb cc dd ee ff
80 03 00 06 00 01 00 00 00 00
80 04 00 06 00 01 00 00 00 00
80 05 00 06 00 01 00 00 00 00
80 06 00 06 00 01 00 02 00 00
80 07 00 06 00 08 00 00 00 00
80 08 00 06 00 08 00 05 ff ff
80 09 00 06 00 01 00 02 00 03
80 0a 00 10 e9 52 90 56 94 f0 2b c9 0a 4d f3 2e 7f 93 da b0
80 0b 00 02 00 00
```

## Alternatives considered

### Canonical JSON

Would require additional rules for duplicate keys, numeric syntax, Unicode,
and canonical serialization. Rejected in favor of bounded fixed-width values.

### Duplicate the outer section directory in `META`

Would create two sources of truth for offsets, flags, and lengths. Rejected;
the outer directory already carries this information and is authenticated
separately by the accepted manifest.

### Store versions as dotted strings

Would add parsing and normalization rules. Rejected in favor of fixed-width
numeric tuples that compare deterministically.

## Consequences

- The schema is bounded, language-independent, and deterministic to serialize.
- Builders must provide a stable package UUID and a compiler build ID
  reproducibly derived from the canonical CBM; they must not insert
  timestamps implicitly.
- The section directory is not duplicated, while container and bytecode
  profile versions are explicit and cross-checked.
- No runtime/package implementation is authorized until this ADR and all
  other dependent decisions are approved and implementation is explicitly
  authorized. ADR-003 and ADR-004 are accepted but do not authorize work.

## Tests required

- Golden byte fixtures for the 148-byte `META` payload above and for each
  field's accepted and rejected encodings.
- Rejection tests for wrong magic/version, reserved bits, lengths, ordering,
  duplicate/missing fields, malformed product IDs, invalid UUID versions or
  variants, invalid version tuples/ranges, and unknown required features.
- Forward-compatibility tests: unknown critical fields reject; unknown
  non-critical fields are skipped only for compatible schema minor versions
  with unchanged known-field semantics.
- Cross-check tests for `spb_format_version` versus the outer header and
  `bytecode_profile_version` versus ADR-013.
- Build-ID tests using the complete CBM test vector, including exact inventory
  path ordering, source-revision encoding, lock/config hashes, toolchain
  ordering, domain separator, and expected 16-byte output.
- Reproducibility tests proving identical CBM inputs produce the same ID and
  changes to source revision, dependency lock, build configuration, compiler
  version, or toolchain version change it.
- Build-system tests proving package IDs are never reused for distinct
  artifacts and are preserved when reproducing the same artifact.
- PHP 8.0-8.5 compatibility tests when the parser is implemented.

## Resolved review decisions

1. Keep the `product_id` grammar and 64-byte maximum. It identifies the
   product namespace and remains stable across product releases.
2. Restrict `package_id` to a 16-byte UUIDv4. The build system must never
   reuse an ID for a different package artifact.
3. Keep `compiler_build_id` at 16 bytes and derive it from the canonical CBM
   using the domain-separated SHA-256 rule above. It identifies a compiler
   build, not a product build.
4. Keep the major/minor schema compatibility policy. Unknown critical fields
   reject; unknown non-critical fields may be skipped only when known field
   semantics remain unchanged.
5. Keep the 4,096-byte maximum `META` size.
6. Keep centrally maintained numeric feature IDs. IDs are permanent and
   never reused; required features remain empty until IDs are formally
   assigned, and unknown required IDs reject.

## Maintainer approval

The maintainer accepted this complete revised specification on 2026-12-05.
The approval includes the three-component version tuples, canonical Compiler
Build Manifest, domain-separated deterministic `compiler_build_id`, corrected
CBM golden fixture, 148-byte `META` golden fixture, TLV encoding, field
validation, compatibility rules, and reader requirements defined above.

Acceptance does not independently authorize Phase 3 or package/runtime
implementation. Implementation remains paused until separately authorized.
