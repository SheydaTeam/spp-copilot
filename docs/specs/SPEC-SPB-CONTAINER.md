# Specification: Phase 3 SPB 1.0 Container

- **Document status:** Revision 1.1; prepared for maintainer specification review
- **Repository path:** `docs/specs/SPEC-SPB-CONTAINER.md`
- **Repository HEAD at preparation:** `7f691a9894d765d98f583c01839508d7b1699062`
- **Scope:** `spb-container` capability only
- **Approval status:** Not approved; implementation is not authorized
- **Normative format:** SPB 1.0
- **Required architecture:** PHP 8.0-8.5, 64-bit only, `PHP_INT_SIZE MUST equal 8`

## 1. Objective

This specification defines one byte-exact SPB 1.0 outer-container reader and
writer for independent pure-PHP implementations. It covers the 64-byte header,
32-byte directory entries, section identity and presence rules, bounds,
overflow rejection, alignment and padding, and the exact final `SIGN` section
envelope. It does not define `META` payload fields, bytecode payload encoding,
private-key storage, detached-signature verification, trust-ring admission,
custom public-key validation, encryption, or VM execution.

The container parser returns structure only. It does not classify a package as
verified or trusted. Signature validation belongs to later authorized modules.

## 2. Normative Sources

The following accepted repository decisions are normative:

| Source | Relevant contract |
|---|---|
| `docs/architecture/ADR/ADR-001-SPB-HEADER.md` | Header, directory, section order, flags, bounds, alignment, padding, `SIGN` boundary |
| `docs/architecture/ADR/ADR-002-CANONICAL-SIGNING.md` | Canonical manifest, signed directory entries, section digests, exact `SIGN` envelope |
| `docs/architecture/ADR/ADR-003-ED25519-PROVIDER.md` | Native Sodium is the sole later detached-signature provider; no custom/fallback verification |
| `docs/architecture/ADR/ADR-004-PUBLIC-KEY-ROTATION.md` | Key-ID derivation and trust-ring boundary; no trust state in this module |
| `docs/architecture/ADR/ADR-014-SPB-META-SCHEMA.md` | Accepted 20-byte `META` header and 148-byte golden fixture; no payload interpretation here |
| `docs/BYTECODE-SPEC.md` | Required/optional section policy and bytecode package boundaries |
| `docs/PHASE-3-SPB-PACKAGING.md` | Phase 3 scope, fail-closed validation, and no-VM boundary |

No accepted ADR is changed by this specification.

## 3. Assumptions and Ambiguities

### 3.1 Assumptions

1. Implementations execute on 64-bit PHP and guard with
   `PHP_INT_SIZE === 8`; 32-bit PHP is unsupported.
2. Numeric values are serialized in unsigned big-endian representation.
3. `PHP_INT_SIZE === 8` is an architecture guard and no arithmetic operation
   is allowed to silently fall back to floating-point behavior.
4. Package payload interpretation remains outside this module. Structural
   validation may validate only the fixed container and `SIGN` envelope.
5. Diagnostic code names are not inventively defined here. Package-container
   failures must use an existing registered code or a separately approved
   proposal. ADR-012 is currently Proposed and does not register container
   codes.

### 3.2 Conflicts resolved by accepted ADR precedence

- `docs/BYTECODE-SPEC.md` §3 contains a conceptual header table with product,
  UUID, and compatibility fields. ADR-001 is the accepted outer-container
  decision and therefore supersedes that table. The actual header has no
  product ID, package UUID, runtime/PHP range, or signing key selector.
- ADR-001's section-count and integer widths are normative. Conceptual
  wording elsewhere that implies a different fixed header or directory layout
  is not normative where it conflicts with ADR-001.
- ADR-001 says the `SIGN` section is excluded from its own signature input.
  ADR-002 resolves the boundary precisely: include the exact `SIGN` directory
  entry and the first 18 bytes of the `SIGN` payload, and omit only the final
  64 signature bytes.
- ADR-014 defines payload semantics for `META`; this container specification
  only bounds and addresses the `META` section. It does not duplicate or
  reinterpret ADR-014 fields.
- ADR-001 names `CONST` as a section, but its directory entry defines every
  section type as exactly four bytes. `CONST` is five bytes and cannot be a
  directory type. The smallest compatible resolution is canonical directory
  type `CONS` (`43 4F 4E 53`) as the 4-byte identifier for the constant-pool
  section. Prose may call this the `CONST`/constant-pool section, but all
  wire bytes, ordering, counts, and duplicate tests use `CONS`. This resolves
  the width conflict without changing the 32-byte entry layout.

### 3.3 Remaining explicit ambiguities

1. Exact public container class names and package namespace are implementation
   API choices, not binary-format requirements. They must not be exposed as
   alternatives that change serialization.
2. Exact stable diagnostic codes for container failures require ADR-012 or a
   separately approved diagnostic addition. This specification names classes
   of rejection but not fabricated machine-readable identifiers.
3. The accepted ADR-001 text permits zero-length non-`SIGN` sections while
   payload schemas decide whether empty payloads are valid. This module
   permits a zero-length non-`SIGN` section only when the section range is
   internally valid; payload validity is deferred.
4. Unknown optional section content has no payload interpretation in this
   module. It is still included in the canonical signing transcript because
   ADR-002 requires every non-`SIGN` directory entry and stored section digest
   to be bound.

## 4. Data Model and Endianness

All integer fields are unsigned big-endian.

- `u16` means exactly 2 bytes.
- `u32` means exactly 4 bytes.
- `u64` means exactly 8 bytes.
- Raw byte comparisons use exact fixed-length byte strings.
- Text section types contain exactly four ASCII bytes in `[A-Z0-9_]{4}`.
- No string length, offset, or count may be converted from untrusted data
  unless width and bound checks complete first.

An implementation must reject an input unless `PHP_INT_SIZE === 8` before
container parsing or serialization. The 64-bit guard is mandatory and no
compatibility fallback is allowed.

## 5. Exact 64-Byte Header

| Offset | Width | Name | Required encoding |
|---:|---:|---|---|
| 0 | 8 | Magic | ASCII `SPBPKG01` |
| 8 | 2 | Major version | `u16be(1)` |
| 10 | 2 | Minor version | `u16be(0)` |
| 12 | 4 | Header size | `u32be(64)` |
| 16 | 4 | Package flags | `u32be(0)` |
| 20 | 4 | Section count | `u32be(N)`, `5 <= N <= 32` |
| 24 | 4 | Directory entry size | `u32be(32)` |
| 28 | 8 | Directory offset | `u64be(64)` |
| 36 | 8 | Package size | `u64be(exact total package length)` |
| 44 | 20 | Reserved | Exactly 20 zero bytes |

Header validation requirements:

1. Input length is at least 64.
2. Byte 0-7 exactly equals `SPBPKG01`.
3. Major/minor exactly 1/0.
4. Header size exactly 64.
5. Package flags exactly zero.
6. Section count is 5-32.
7. Directory entry size exactly 32.
8. Directory offset exactly 64.
9. Package size is a safe bounded u64 and equals `strlen($input)`.
10. Reserved bytes 44-63 are exactly zero.

No other header flags or header fields are valid in SPB 1.0.

## 6. Exact 32-Byte Directory Entry

The directory starts at offset 64. It contains exactly `N * 32` bytes and is
therefore at most 1024 bytes.

| Offset within entry | Width | Name | Required encoding |
|---:|---:|---|---|
| 0 | 4 | Section type | Four bytes matching `[A-Z0-9_]{4}` |
| 4 | 4 | Section flags | `u32be`; bit 0 mandatory; all other bits zero |
| 8 | 8 | Section offset | Absolute package offset, `u64be` |
| 16 | 8 | Section length | Exact stored byte length, `u64be` |
| 24 | 8 | Reserved | Exactly eight zero bytes |

The directory entry range is:

```text
entryStart = 64 + (index * 32)
entryEnd   = entryStart + 32
```

A parser must reject if `N * 32 > 1024`, if directory arithmetic overflows,
or if `64 + N*32 > package size`.

## 7. Section and Flag Semantics

### 7.1 Section flags

ADR-001 states that bit 0 indicates whether a reader must understand/process
a section and reserves all other bits as zero. This specification therefore
uses the accepted provenance exactly: bit 0 set is mandatory/critical and
bit 0 clear is optional/non-critical. That is the exact semantic already
defined in ADR-001, not a new flag definition.

- Section flag bit 0 (`0x00000001`) marks a section as mandatory to understand.
- Every required section sets bit 0.
- `SIGN` sets bit 0.
- All nonzero bits other than bit 0 are reserved and invalid.
- A section not setting bit 0 is non-critical/optional for this container
  layer.
- The flags are directory metadata and do not add compression or encryption
  meaning.

### 7.2 Required section types

The following sections are required exactly once:

| Section | Required semantics |
|---|---|
| `META` | Required; payload validity is ADR-014's responsibility |
| `CONS` | Required; canonical 4-byte constant-pool section; payload validity is delegated |
| `SYMB` | Required; payload validity is delegated |
| `CODE` | Required; payload validity is delegated |
| `SIGN` | Required, exactly 82 bytes, physically and directory-last |

The known conditional sections are:

| Section | Presence rule |
|---|---|
| `CLAS` | Conditional; required only when the bytecode semantic validator finds a class reference or descriptor requirement |
| `FUNC` | Conditional; required only when the bytecode semantic validator finds a function descriptor requirement |
| `EXCP` | Conditional; required only when the bytecode semantic validator finds exception-region data |
| `IMPT` | Conditional; required only when the bytecode semantic validator finds native imports/calls |
| `SMAP` | Optional and policy-controlled |

When `CLAS`, `FUNC`, `EXCP`, or `IMPT` appears, it must set bit 0. `SMAP` may
set bit 0 or clear it according to whether its payload must be understood,
but every unknown future flag remains reserved.

The container parser does not interpret `CODE`, `SYMB`, or other payloads and
therefore cannot determine whether CLAS/FUNC/EXCP/IMPT is semantically
required. It validates presence, order, flags, bounds, and uniqueness only.
The later bytecode semantic validator is responsible for cross-section
references and conditional presence.

### 7.3 Ordering and duplicate rules

The recognized order is:

```text
META, CONS, SYMB, CLAS, FUNC, CODE, EXCP, IMPT, SMAP, SIGN
```

Directory entries must appear in exactly ascending recognized physical order.
All recognized non-`SIGN` sections retain the relative order shown above.
Unknown optional sections must appear after all recognized non-`SIGN` sections
and before `SIGN`. Multiple unknown optional sections are sorted by their exact
four raw ASCII bytes in ascending lexicographical byte order.
Omitted optional sections do not create placeholders. A `SIGN` entry is always
the final directory entry and its section payload is physically last.
ADR-001 has no accepted rule for unknown-section placement. The rule in this
revision is the smallest compatible extension: recognize the ADR-001
sequence, append unknown optional types deterministically after that sequence,
and preserve SIGN as last.

A duplicate section type in any directory entry is rejected. The parser must
reject:

- Any out-of-order recognized entry.
- A recognized entry that appears after `SIGN`.
- `SIGN` followed by any directory entry or section payload.
- Any missing required section.
- A `SIGN` directory entry or payload whose length is not exactly 82.

Unknown section types matching `[A-Z0-9_]{4}`:

- If bit 0 is set, reject as an unknown critical section.
- If bit 0 is clear, the section is unknown optional. The parser may skip
  payload interpretation only after directory fields, reserved bytes, bounds,
  alignment, padding, and canonical-signature-entry handling are validated.
- Unknown optional sections must still be included in the canonical signing
  transcript.

## 8. Exact SIGN Envelope

The `SIGN` payload is exactly 82 bytes:

| Offset | Width | Name | Required encoding |
|---:|---:|---|---|
| 0 | 2 | Algorithm ID | `u16be(0x0001)` = Ed25519 detached signature |
| 2 | 16 | Key ID | Exactly 16 raw bytes; derived per ADR-004 |
| 18 | 64 | Signature | Exactly 64 raw Ed25519 signature bytes |

Container validation requirements:

1. `SIGN` directory length equals 82.
2. `SIGN` payload begins at the directory-provided offset.
3. `SIGN` payload ends exactly at the package size.
4. Algorithm ID equals `0x0001`.
5. Key ID length is exactly 16 by fixed layout.
6. Signature length is exactly 64 by fixed layout.
7. Unsupported algorithm, short envelope, trailing bytes, or missing SIGN are
   rejected.
8. Container parsing does not determine key trust, public-key validity, or
   signature cryptographic success.

No other envelope version or trailing metadata is valid in SPB 1.0.

## 9. Bounds and Integer Safety

### 9.1 Fixed limits

| Limit | Required value |
|---|---:|
| Maximum package size | 268,435,456 bytes |
| Maximum individual section size | 134,217,728 bytes |
| Maximum section count | 32 |
| Minimum section count | 5 |
| Maximum directory size | 1,024 bytes |
| Minimum header size | 64 bytes |
| Required architecture integer size | 8 bytes |

A package that does not fit these limits is rejected.

### 9.2 Unsigned u64 parsing

Before converting a u64:

1. Read exactly eight bytes.
2. If its first four bytes are nonzero, reject as outside this format's
   256 MiB-compatible bounds. This rejection avoids PHP signed-64 conversion
   and arbitrary large-integer arithmetic.
3. Parse only the low four bytes with `u32` arithmetic.
4. Confirm the value is at or below the relevant limit.
5. Confirm `offset <= packageSize`,
   `length <= packageSize`, and `offset <= packageSize - length`.

An implementation may reject based on more significant u64 bytes earlier,
provided no value within an accepted 256 MiB package is rejected. It must not
convert a u64 that could be negative when represented as a signed PHP integer.
It must not use floating-point casts or silently use modulo/wraparound.

### 9.3 u32 arithmetic

The section count is u32 but must be checked before multiplication:

```text
if sectionCount < 5 || sectionCount > 32: reject
directorySize = sectionCount * 32
if directorySize > 1024: reject
```

Offsets and lengths are first bounded through u64 parsing and then compared
with the already bounded package size. No PHP integer multiplication or
addition may execute before its overflow proof is complete.

## 10. Alignment, Padding, and Range Rejection

1. Compute `directoryEnd = 64 + (N * 32)`.
2. Directory end is already 8-byte aligned because 64 and 32*N are divisible
   by 8.
3. The canonical first section offset is exactly `directoryEnd`.
4. For every subsequent section in canonical directory order:

   ```text
   nextSectionOffset = align_up(previousSectionOffset + previousSectionLength, 8)
   ```

   where `align_up(value, 8) = value + ((8 - (value % 8)) % 8)`.
5. Every section offset must remain 8-byte aligned.
6. Only the minimum zero padding required for alignment is permitted.
7. Excess zero padding is malformed canonical padding and is rejected.
8. For zero-length sections, `previousSectionLength == 0`, so the next offset
   equals the aligned previous offset and consecutive zero-length sections
   occupy the same 8-byte offset cursor. They remain distinct directory
   entries but contribute no bytes.
9. A zero-length section does not permit an intervening gap.
10. Every section range must satisfy
   `offset <= packageSize - length`.
11. `SIGN` must have exactly:
   `offset + 82 == packageSize`.
12. Sections and directory ranges must not overlap.
13. Sections must not overlap each other.
14. A gap is padding only when its length is exactly
   `align_up(previousEnd, 8) - previousEnd`; this includes a zero-length gap.
15. No additional zero-filled gap is permitted.
16. Every padding byte must be zero.
17. Any nonzero padding byte is rejected.
18. Excess zero padding is rejected even when padding bytes are zero.
19. Any byte after the final `SIGN` range is trailing data and is rejected.
20. A physically disordered section payload is rejected even if directory
   entries happen to appear in sorted order.
21. Every section except `SIGN` may be zero length, and the zero-length range
   must not overlap; payload schemas decide whether the specific section may
   be empty.

For each section in directory order:

```text
previousEnd = directoryEnd
for index, section in directory order:
    expectedOffset = directoryEnd if index == 0
                   = align_up(previousEnd, 8) otherwise
    if section.offset != expectedOffset: reject excess-or-missing padding
    if section.offset % 8 != 0: reject alignment
    if section.offset > packageSize - section.length: reject range
    if section.offset < previousEnd: reject overlap/out-of-order
    gap [previousEnd, section.offset) must contain zero bytes
    previousEnd = section.offset + section.length
```

The same section range validation is completed before allocation or section
payload copying.

## 11. Canonical Signing Transcript Boundary

For structural container validation, the canonical transcript is not
reconstructed. It is not this module's cryptographic verification
responsibility. Its exact accepted contract is ADR-002:

```text
ASCII("SPBPKG01-MANIFEST-V1") || 0x00
|| exact 64-byte header
|| u32be(N)
|| for each directory entry in directory order:
     exact 32-byte entry
     if entry is not SIGN:
       SHA-256(exact stored section bytes)
     if entry is SIGN:
       first 18 bytes of the 82-byte SIGN payload
```

Requirements:

1. The exact 64-byte header is copied.
2. `N` is the total directory-entry count including `SIGN`.
3. The exact 32-byte `SIGN` directory entry is included.
4. The 64-byte signature bytes are omitted.
5. No `SIGN` section digest is calculated.
6. Every non-`SIGN` section, including unknown optional sections, contributes
   one 32-byte SHA-256 digest.
7. Unknown optional section entries and bytes are bound identically to known
   sections.
8. Padding bytes are not copied into the transcript; all nonzero padding is
   rejected structurally.
9. Section offsets and lengths are bound through their exact directory entries.
10. Unsupported algorithm or malformed `SIGN` is rejected before cryptographic
    verification.

No custom signing or verification implementation is included by this module.

## 12. Parser Validation Order

To ensure independent implementations reject the same input deterministically,
validate in this order:

1. Architecture guard: `PHP_INT_SIZE === 8`.
2. Input is a PHP string, exact length is at least 64, and exact length is at
   most 268,435,456.
3. Fixed header magic and fields:
   magic, major/minor, header size, package flags, initial count range,
   directory entry size, directory offset, package-size u64, and reserved bytes.
   The initial count check may reject outside 5-32 here.
4. Package-size u64 proof and equality with exact input length.
5. Directory bounds: prove `64 + N*32 <= 1024` and `64 + N*32 <= packageSize`.
6. Parse every directory entry into basic fields:
   exact ASCII section type, flags, reserved bytes, u64 offset and u64 length.
7. Duplicate/type-pattern checks and canonical recognized/unknown ordering
   checks. Required and final-`SIGN` checks may complete here.
8. Before reading payload bytes, prove every directory-provided u64 offset and
   length is within package size and within each section bound.
9. Perform physical section ordering and alignment.
10. Perform overlap, minimal-padding, padding-byte, and trailing-byte checks.
11. Validate the now-proven-safe 82-byte `SIGN` payload:
   algorithm ID is `0x0001`, key-ID and signature fixed widths are implicit,
   and no payload/trailing data exists outside it.
12. Reject unknown critical sections and complete unknown optional structural
    ordering and transcript-participation checks.
13. Return raw untrusted container data. No payload is allocated or copied
    before its range is proven. No signature or trust validation occurs.

If multiple defects exist, the earliest failing stage is deterministic. It
does not require reporting every defect in one package.

## 13. Compression and Encryption

- Compression is unsupported.
- A section logical length must equal its stored length.
- No compression flag or decompression mechanism is valid.
- No encryption fields or encryption metadata are valid for SPB 1.0.
- Any nonzero header/directory/section flag indicating compression or
  encryption is rejected.
- No universal key or decryption secret may be added to a container.
- Encryption may be introduced only under a separately approved ADR.

## 14. Public API Contract

Implementation may use the existing namespace convention, but the specification
requires these semantic contracts:

```php
SpbContainer::parse(string $bytes): SpbContainer
SpbContainer::serialize(): string
SpbContainer::getSection(string $type): string
SpbContainer::getSections(): array
SpbSectionNotFoundException
InvalidSpbException
```

`getSection(string $type)`:

- If the exact four-byte section type is present, return the exact raw payload
  bytes, including a present zero-length section as `""`.
- If the section is absent, throw `SpbSectionNotFoundException`.
- If `type` is not exactly four ASCII bytes matching `[A-Z0-9_]{4}`, throw
  `InvalidSpbException` rather than treating it as a section lookup.

This throws, rather than returns `null`, so an absent section is distinguishable
from a present zero-length section.

`getSections()` returns a plain, ordered list of immutable value records:

```php
[
    ['type' => 'META', 'flags' => 1, 'offset' => 96, 'length' => 148, 'payload' => '...'],
]
```

The implementation may expose objects instead of arrays only if the public API
preserves these exact fields and their types:

- `type`: exact four-byte ASCII string.
- `flags`: unsigned 32-bit integer value.
- `offset`: bounded package-relative PHP integer.
- `length`: bounded PHP integer.
- `payload`: exact raw bytes for this module.

The list is ordered by canonical directory order. It must not contain a
verified, trusted, or signature-valid state.

`parse()`:

- Returns raw untrusted structure only.
- Never verifies a signature.
- Never performs key trust or public-key validation.
- Never executes or exposes bytecode as executable behavior.

`serialize()`:

- Requires a fully structurally validated section model.
- Emits canonical byte-exact header and directory data.
- Does not repair invalid input or silently normalize values.

`getSections()` returns directory metadata and raw section lengths/offsets;
it must not expose a verified/trusted package state.

## 15. Golden Binary Fixtures

At minimum:

1. A valid structural golden fixture with a 64-byte header, canonical directory,
   required sections, and an 82-byte `SIGN` envelope.
2. A 64-byte header golden fixture.
3. A 32-byte directory-entry golden fixture.
4. An exact 82-byte `SIGN` envelope with test-only algorithm/key/signature
   data.
5. The accepted 148-byte ADR-014 `META` golden fixture.
6. A canonical signing transcript golden fixture covering known and unknown
   optional section entries.
7. The CBM golden fixture and expected build-ID fixture remain source-linked
   to ADR-014; this container module does not regenerate them.
8. A five-entry section-count boundary fixture containing exactly `META`,
   `CONS`, `SYMB`, `CODE`, and `SIGN`, with no conditional or unknown sections.
9. A four-entry rejection fixture that proves the 5-entry minimum.
10. A 32-entry fixture whose 21 unknown optional slots are sorted
    lexicographically and whose all 31 non-`SIGN` entries occupy the canonical
    recognized/unknown placement.
11. An unknown-section ordering fixture containing `META`, `CONS`, `SYMB`,
    `CODE`, `ZZZZ`, `AAAA`, `SIGN` in directory order must be rejected; the
    canonical directory order is `META`, `CONS`, `SYMB`, `CODE`, `AAAA`,
    `ZZZZ`, `SIGN`. Both fixtures use the same section lengths and bytes.
12. A minimal-padding fixture where the 148-byte META section starts exactly
    at directory end and each later section starts at
    `align_up(previousSectionOffset + previousSectionLength, 8)`.
13. An excess-zero-padding fixture with the same logical section set but at
    least one extra zero byte gap; it must differ from the canonical fixture
    and must be rejected.
14. A zero-length-section fixture containing consecutive `CLAS`, `FUNC`,
    `EXCP`, or `IMPT` entries with length zero and identical offsets according
    to canonical directory order. The container module accepts the structure;
    the later bytecode semantic validator decides whether the payload is
    semantically valid.
15. A final-SIGN fixture whose payload is exactly 82 bytes and
    `SIGN.offset + 82 == packageSize == total actual bytes`.

Canonical ordering and padding fixtures must declare, for every entry:

```text
type, flags, offset, length
```

Their bytes must be independently reproducible. Equivalent logical inputs
must produce the same header, directory, section bytes, padding bytes, and
package length.

Structural golden fixtures may use a fixed 64-byte test signature value. They
must not imply cryptographic validity. Ephemeral test key/signature fixtures
belong only to the later signature-contract and package-verification modules.
No private key may be committed.

No golden fixture may contain absolute local paths, credentials, customer
data, or production signing material.

## 16. Rejection Test Requirements

The implementation must fail for, at minimum:

- non-64-bit PHP, including `PHP_INT_SIZE !== 8`;
- inputs shorter than 64 bytes;
- package sizes above 256 MiB;
- header section counts 4 and below minimum, 5 accepted boundary, and 32
  accepted boundary;
- header section count above 32;
- wrong magic, version, header size, flags, count, directory size, offset,
  or reserved bytes;
- package-size mismatch or trailing bytes;
- u64 values whose high bytes make them outside format bounds;
- directory sizes above 1024 bytes;
- section sizes above 128 MiB;
- truncated or unallocated directory entries;
- noncanonical section type;
- duplicate sections;
- out-of-order directory entries;
- missing required sections;
- `SIGN` not last;
- `SIGN` length not 82;
- unsupported algorithm;
- malformed key-ID/signature lengths;
- unknown critical sections;
- nonzero unknown reserved bytes or unsupported flags;
- overlapping sections or directory/section overlap;
- sections before the directory end;
- misaligned offsets;
- out-of-bounds ranges;
- arithmetic overflow or underflow;
- nonzero padding;
- excess zero padding or any non-minimal section placement;
- noncanonical unknown optional placement;
- unsorted multiple unknown optional section types;
- zero-length and consecutive zero-length section placement differences;
- final `SIGN` whose `offset + 82 != packageSize`;
- trailing bytes after `SIGN`;
- a non-`SIGN` section outside directory order;
- `SIGN` before a physical or directory section;
- compression or encryption indicators.

Every rejection test must assert a controlled failure, not an unchecked
warning, PHP type error, integer wraparound, floating-point conversion, or
undefined-behavior crash.

## 17. Traceability Matrix

| Requirement ID | Normative source | Normative requirement | Planned test |
|---|---|---|---|
| CT-001 | ADR-001, ADR-002 | Header/directory exact-width big-endian layout | Header/directory golden fixtures |
| CT-002 | ADR-001 | Header offsets 0-63 and exact 64-byte size | Header offset/width boundary tests |
| CT-003 | ADR-001 | Directory entry exact 32-byte layout | Entry offset/width golden tests |
| CT-004 | ADR-001 | Recognized section order and no duplicates/placeholders | Duplicate/out-of-order/missing tests |
| CT-005 | ADR-001, BYTECODE-SPEC §4 | Unconditional required sections; conditional presence delegated to bytecode semantic validator | Required-section and cross-module contract tests |
| CT-006 | ADR-001 | Header/directory reserved bytes and flags | Reserved/unsupported-flags tests |
| CT-007 | ADR-001 | 8-byte alignment and zero padding | Alignment and padding tampering tests |
| CT-008 | ADR-001 | 256 MiB package, 128 MiB section, 32-entry, 1 KiB directory limits | Boundary and overflow tests |
| CT-009 | ADR-001 | Overflow-safe u64 parsing without float/unchecked cast | High-u64, range, overflow tests |
| CT-010 | ADR-001 | Reject overlap, truncation, trailing bytes, malformed ranges | Range/overlap/trailing/truncation tests |
| CT-011 | ADR-001, ADR-002 | `SIGN` mandatory and physical/directory last | Missing/nonfinal SIGN tests |
| CT-012 | ADR-002 | Exact 82-byte `SIGN`: 2-byte algorithm, 16-byte key ID, 64-byte signature | SIGN envelope golden/rejection tests |
| CT-013 | ADR-002 | Exact canonical transcript construction boundary | Golden transcript and tampering tests |
| CT-014 | ADR-002 | Unknown optional section entry and digest included | Unknown optional transcript fixture |
| CT-015 | ADR-002 | 64-byte signature excluded, no SIGN digest | Transcript golden fixture |
| CT-016 | ADR-001, ADR-002 | Compression and encryption rejection | Unsupported flag/header/section tests |
| CT-017 | ADR-001 | Unknown critical reject; unknown optional structurally skip only | Unknown critical/optional tests |
| CT-018 | ADR-001, Phase 3 | Parser validation before allocation/payload interpretation | Allocation-boundary and malformed-range tests |
| CT-019 | ADR-003, ADR-004 | Container parser has no signature trust or key-trust state | API/contract tests; no trusted-package result |
| CT-020 | Approved 64-bit policy | Reject 32-bit PHP and non-8 `PHP_INT_SIZE` | Six-version 64-bit matrix and architecture assertion |
| CT-021 | ADR-014 | No interpretation/repair of `META`; accepted fixture remains separate | ADR-014 golden 148-byte cross-contract test |
| CT-022 | Phase 3 | No VM, license, encryption, custom crypto, or fallback | Source boundary and test-policy checks |
| CT-023 | ADR-001 extension resolution | Unknown optional sections follow all recognized non-SIGN sections and sort by raw ASCII bytes | Multiple unknown optional golden and tampering fixtures |
| CT-024 | ADR-001, ADR-002 | Unknown optional placement and bytes remain in canonical transcript | Unknown-section transcript and ordering fixtures |
| CT-025 | ADR-001 | First section offset is directoryEnd; later offsets use align_up | Exact-placement and alignment golden fixtures |
| CT-026 | ADR-001 | Excess zero padding is rejected; only minimum alignment padding is allowed | Excess-zero-padding rejection and minimal-padding fixtures |
| CT-027 | ADR-001, ADR-002 | Zero-length sections preserve canonical next offsets and consecutive offsets | Zero-length/consecutive-zero-length fixtures |
| CT-028 | ADR-001 | Valid section count is 5-32; four-entry and 33-entry boundaries reject | Counts 4, 5, 32, and 33 fixtures |
| CT-029 | ADR-001 exact field wording | Flag bit 0 is accepted mandatory/critical provenance; unsupported bits reject | Flag semantic and reserved-bit tests |
| CT-030 | ADR-002 | SIGN payload is not read until proven range-safe; algorithm validation follows padding/range checks | Out-of-range SIGN/padding-before-payload tests |
| CT-031 | ADR-001, ADR-002 | Final SIGN offset plus 82 equals exact package size | Final-SIGN end-boundary fixture |
| CT-032 | Container API contract | Absent section throws not-found; present zero-length is `""` | Absent/present-zero-length API tests |
| CT-033 | BYTECODE-SPEC, bytecode verifier | Bytecode semantic validator owns CLAS/FUNC/EXCP/IMPT conditional requirements | Cross-module semantic-presence contract tests |

## 18. Cross-Module Boundaries

Later modules may consume this module only as raw, untrusted structure:

- `meta-schema` validates ADR-014 payload data.
- `canonical-signing` constructs/reproduces the ADR-002 transcript.
- `package-api` owns Builder/Reader/CLI and must not expose trusted state.
- `package-verification` provides Native Sodium preflight and detached
  signature verification only.

This module must not import or call the custom Ed25519 public-key validator,
Runtime Trust Ring, VM, encryption provider, or a fallback cryptographic API.

## 19. Success Criteria

The specification is implementable only if independent PHP implementations
produce byte-identical bytes for the same canonical input and reject the same
malformed structures. The module is complete when:

- The exact 64-byte header and 32-byte directory entry serialize and parse
  byte-for-byte.
- Required/optional/unknown section rules are deterministic.
- The exact 82-byte `SIGN` envelope is enforced.
- Canonical transcript participation of known and unknown sections is
  byte-exact.
- All range, overflow, alignment, padding, overlap, truncation, and trailing
  tests fail closed.
- No 32-bit compatibility path exists.
- No package is exposed as verified or trusted.
- No VM or cryptographic trust state is introduced.

## 20. Revision Identity

- This is specification revision 1.1.
- Repository path:
  `docs/specs/SPEC-SPB-CONTAINER.md`.
- Repository HEAD at preparation:
  `7f691a9894d765d98f583c01839508d7b1699062`.
- The complete-file SHA-256 is recorded externally with the maintainer review
  package; it is not embedded into the file to avoid a self-referential digest.
- Implementation must not begin until this specification is approved in a later
  maintainer turn.
