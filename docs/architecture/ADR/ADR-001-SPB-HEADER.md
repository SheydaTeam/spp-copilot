# ADR-001: SPB Header and Section Directory

- **Status:** Accepted
- **Decision:** Approved by the maintainer on 2026-12-04 for the SPB 1.0
  outer-container layout only
- **Date:** 2026-12-04
- **Scope:** SPB 1.0 outer container only; section payload schemas and
  signature framing are specified separately

## Context

The compiler and pure-PHP runtime need one bounded, deterministic package
layout. The format must be parseable on PHP 8.0-8.5, validate section bounds
before interpreting payloads, and permit unknown optional sections to be
skipped without excluding them from package authentication.

The Phase 3 prompt supplied the header and directory layout, section ordering,
limits, and padding requirements below. The header's reserved field has been
increased to 20 bytes to make the specified 64-byte header total consistent.
This ADR records the accepted outer-container profile. It does not authorize
package implementation, which still requires explicit authorization.

## Decision

Use an uncompressed SPB 1.0 container with a fixed-width, big-endian header
and fixed-size section directory entries. The reader validates the complete
container structure before passing sections to metadata, signature, or
bytecode validation.

### Header

The header size is exactly 64 bytes. All integer fields are unsigned
big-endian.

| Field | Width | Proposed value or constraint |
|---|---:|---|
| Magic | 8 bytes | ASCII `SPBPKG01` |
| Major version | 2 bytes | `1` |
| Minor version | 2 bytes | `0` |
| Header size | 4 bytes | `64` |
| Package flags | 4 bytes | `0`; all non-zero values rejected |
| Section count | 4 bytes | At most `32`; required sections are checked separately |
| Directory entry size | 4 bytes | `32` |
| Directory offset | 8 bytes | `64` |
| Package size | 8 bytes | Exact total input length |
| Reserved | 20 bytes | All zero; selected to complete the 64-byte header |

The field widths total exactly 64 bytes.

The runtime rejects unsupported format versions, any header-size or
directory-entry-size mismatch, non-zero reserved bytes, unsupported flags,
invalid section counts, and any package-size mismatch.

### Section directory

The directory immediately follows the header at byte offset 64. Its size is
`section_count * 32` and must not exceed 1 KiB.

| Field | Width | Proposed value or constraint |
|---|---:|---|
| Section type | 4 bytes | Four bytes matching `[A-Z0-9_]{4}` |
| Section flags | 4 bytes | Bit 0 is mandatory; all other bits are reserved and zero |
| Section offset | 8 bytes | Absolute byte offset from package start |
| Section length | 8 bytes | Exact stored byte length |
| Reserved | 8 bytes | All zero |

The directory has one entry for each included section, in the same order as
the physical sections. Duplicate section identifiers are invalid. The
recognized identifiers and order are:

1. `META`
2. `CONST`
3. `SYMB`
4. `CLAS`
5. `FUNC`
6. `CODE`
7. `EXCP`
8. `IMPT`
9. `SMAP`
10. `SIGN`

The section-presence policy follows `BYTECODE-SPEC.md` §4: `META`, `CONST`,
`SYMB`, `CODE`, and `SIGN` are always required; `CLAS`, `FUNC`, `EXCP`, and
`IMPT` are required when used; `SMAP` is optional. Every included section
appears exactly once. `SIGN` is mandatory and always last.

Section flag bit 0 indicates whether a reader must understand/process that
section to accept the package. Required sections and `SIGN` must set it.
Unknown sections with bit 0 set are rejected; unknown sections with bit 0
clear may be skipped only after their directory fields, bounds, alignment,
padding, and signature-manifest entry have been validated.

The container layer permits a zero-length section, but each section's payload
schema decides whether an empty payload is valid. `SIGN` must contain its
required signature metadata and therefore cannot be empty. This avoids
assigning payload-specific semantics in the outer-container ADR.

### Bounds, ordering, and padding

- Maximum package size: 256 MiB (`268,435,456` bytes).
- Maximum section count: 32.
- Maximum individual section size: 128 MiB (`134,217,728` bytes).
- Maximum directory size: 1 KiB (`1,024` bytes).
- Every section starts at an 8-byte-aligned offset after the directory.
- Sections do not overlap the header, directory, or one another.
- Physical sections and directory entries follow the section order above;
  omitted optional sections do not create placeholders.
- Any padding between the directory/sections or between sections consists
  solely of zero bytes and is validated as such.
- `Package Size` equals the actual package byte length. Trailing bytes are
  rejected.
- Compression is not supported. Stored length is the section's logical
  length; no decompression is performed.

The reader checks each offset and length against the package and section
limits before calculating end positions. It must use overflow-safe bounds
checks and must not cast an unchecked 64-bit value to a PHP integer. Since all
accepted positions are bounded by 256 MiB, an implementation can reject
out-of-range high bytes before conversion.

### Signature boundary

`SIGN` is mandatory and physically last. It contains the signature metadata,
key identifier, algorithm identifier, and signature bytes as specified by
ADR-002. The canonical signing representation covers package metadata and
all included section identifiers, flags, exact lengths, and content digests,
including unknown optional sections. The `SIGN` section is excluded from its
own signature input; ADR-002 must define precisely whether this exclusion also
omits the `SIGN` directory entry.

Signing uses Ed25519 with SHA-256 section digests. The private key remains in
controlled release infrastructure. The runtime uses the approved public-key
ring and fails closed for unknown key identifiers. Encryption is disabled in
SPB 1.0.

The Runtime requires the native PHP Sodium extension. It calls
`sodium_crypto_sign_verify_detached()` directly and fails closed if Native
Sodium is unavailable or fails its preflight. There is no bundled PHP,
OpenSSL, WordPress compatibility, or other verification fallback.
ADR-003 and ADR-004 are Accepted by the maintainer. Native PHP Sodium is the
sole detached-signature provider, and the custom SPP validator is the
separate strict public-key validation component. Their acceptance does not
authorize implementation or Phase 3.

### Metadata location

The 64-byte header does not carry product identifiers, package UUID,
runtime/PHP compatibility ranges, or a signing key identifier. Product,
package, runtime, and PHP metadata are specified in the accepted ADR-014
`META` schema; signing algorithm and key identifier are specified in `SIGN`.
The conceptual header field list in `BYTECODE-SPEC.md` §3 is superseded by
these accepted format decisions.

## Alternatives considered

### TLV header and directory

Flexible but adds parsing branches and variable-length bounds handling without
a current versioning requirement that needs the extra flexibility.

### JSON metadata followed by binary sections

Human-readable, but does not itself provide canonical byte serialization and
would require another format contract for duplicate keys, numeric ranges, and
canonical encoding.

## Consequences

- A fixed layout makes header and directory validation deterministic and
  bounded.
- SPB 1.0 has no compression or encryption fields to interpret.
- Payload schemas remain separate from this outer-container ADR.
- The signature contract depends on ADR-002; public-key trust depends on
  ADR-003 and ADR-004.
- Compatibility and package identity metadata move into `META`, rather than
  expanding the fixed header.

## Security implications

The reader rejects malformed and out-of-range data before payload processing.
Unknown optional sections remain authenticated even when skipped. Structural
validity and a valid signature establish package integrity/authenticity, not
execution safety or authorization.

## Dependent decisions and implementation boundary

1. **Metadata schema:** The current revised ADR-014, including its
   three-component version encoding and deterministic compiler build ID, is
   Accepted by the maintainer on 2026-12-05.
2. **Signature transcript:** ADR-002 is Accepted and includes the exact
   `SIGN` directory entry and its 18-byte algorithm/key-ID prefix, excluding
   only the 64-byte signature.
3. **Provider and trust store:** ADR-003 and ADR-004 are Accepted. These
   accepted decisions and ADR-014 do not authorize reader implementation.

The decision resolves section identifiers to four uppercase ASCII letters,
digits, or underscores; uses the section-presence policy from
`BYTECODE-SPEC.md` §4; and permits empty sections only when the corresponding
payload schema accepts them. These are normative parts of this accepted ADR,
not independent implementation choices.

## Approval gate

ADR-001 is Accepted for the outer-container layout only. ADR-002, ADR-003,
ADR-004, and ADR-014 are accepted; their acceptance does not authorize
implementation. Phase 3 package code must not begin until any other required
dependent decisions are approved and implementation is explicitly authorized.
