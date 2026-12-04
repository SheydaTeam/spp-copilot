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
This ADR records the profile as a proposal; no package implementation is
authorized until the ADR is approved and its remaining open questions are
resolved.

## Proposed decision

Use an uncompressed SPB 1.0 container with a fixed-width, big-endian header
and fixed-size section directory entries. The reader validates the complete
container structure before passing sections to metadata, signature, or
bytecode validation.

### Header

The proposed header size is exactly 64 bytes. All integer fields are unsigned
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
ADR-003 remains Proposed pending its PHP 8.0-8.5 evidence and explicit
approval. ADR-004 must freeze public-key records and rotation details for the
embedded key ring; its strict Ed25519 public-key validation requirements are
not weakened by this provider selection.

### Metadata location

The 64-byte header does not carry product identifiers, package UUID,
runtime/PHP compatibility ranges, or a signing key identifier. The proposal
places product/package/runtime/PHP metadata in `META` and signing algorithm
and key identifier in `SIGN`. Their exact serialization and validation rules
must be specified in the relevant package/signing ADRs. This differs from
the conceptual header field list in `BYTECODE-SPEC.md` §3, which must be
reconciled before this ADR is accepted.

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

## Open dependencies before package implementation

1. **Metadata schema:** ADR-014's prior revision was approved, but its revised
   version encoding and compiler build-ID rules are Proposed pending review.
2. **Signature transcript:** ADR-002 is Accepted and includes the exact
   `SIGN` directory entry and its 18-byte algorithm/key-ID prefix, excluding
   only the 64-byte signature.
3. **Provider and trust store:** ADR-003 and ADR-004 remain Proposed. They
   must specify the exact reviewed PHP verifier version, strict public-key
   validation, Runtime release authentication, and public-key record/rotation
   formats before reader implementation.

The proposal resolves section identifiers to four uppercase ASCII letters,
digits, or underscores; uses the section-presence policy from
`BYTECODE-SPEC.md` §4; and permits empty sections only when the corresponding
payload schema accepts them. These are normative parts of this proposed ADR,
not independent implementation choices.

## Approval gate

ADR-001 is Accepted for the outer-container layout only. The remaining
dependencies above must be resolved in their respective ADRs before package
construction or parsing code begins. This acceptance does not authorize
implementation; Phase 3 package code must not begin before ADR-003 and ADR-004
are also approved, along with ADR-014 and all other required dependent format
decisions, and implementation is explicitly authorized.
