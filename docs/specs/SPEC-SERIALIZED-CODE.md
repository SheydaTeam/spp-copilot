# SPP Serialized CONS, SYMB, FUNC, and CODE Specification

**Status:** `RECOMMENDED_FOR_APPROVAL`; draft, not accepted
**Revision:** 1.8
**Profile:** Profile 1.0

## 1. Scope

This document defines proposed exact payload formats for CONS, SYMB, FUNC,
and CODE. It preserves ADR-001, ADR-002, ADR-013, and ADR-014 and modifies
none of them.

Signature verification is required before semantic CODE validation.

## 2. Common binary rules

- Integers are unsigned big-endian unless explicitly signed.
- U32 indexes and offsets are exactly four bytes.
- The first record index is zero.
- Reserved fields and unsupported flag bits are zero; nonzero rejects.
- No implicit alignment padding is permitted.
- `CODE` contains no unaccounted gaps.
- Trailing bytes are rejected for every Section unless an explicit
  section-specific rule permits them.
- No current CONS, SYMB, FUNC, or CODE rule permits trailing bytes.
- Exact Section-length checks are mandatory for all four Sections.
- Canonical record ordering is explicit below.
- All section lengths are exact and are checked without overflow.
- No unbounded recursion or allocation is permitted while parsing.

## 3. CONS

The canonical outer constant-pool Section identifier is the exact four-byte
ASCII identifier `CONS` (`43 4F 4E 53`). It is distinct from:

- the payload magic `SPPCONS1`;
- the Profile 1.0 bytecode opcode `CONST`.

ADR-001 uses `CONST` only as a prose label for the constant-pool Section.
Because ADR-001 also defines a four-byte Section Type field, `CONST` cannot be
the five-byte wire identifier. Repository container implementation and package
fixtures use `CONS`; this forensic resolution is
`RESOLVED_AS_DOCUMENTATION_NAMING`. The ADR-001 prose should receive a future
maintainer-authorized editorial correction; no binary layout change is made.

ADR-001's required Section set is `META`, `CONS`, `SYMB`, `CODE`, and `SIGN`.
The 5-entry minimum and 32-entry maximum remain container rules.

ADR-001, "Section directory", permits zero-length outer Sections in general,
but each payload schema decides whether empty is valid.

This payload schema does not permit a zero-length CONS section: its fixed
32-byte header remains mandatory. A zero-record pool is represented by a valid
32-byte header with `recordCount == 0` and `recordAreaLength == 0`. Therefore:

- A package must contain exactly one canonical constant-pool Section: `CONS`.
- Its declared and physical lengths must equal at least 32 bytes.
- A zero-length outer payload is invalid for this payload schema.
- If a CONS reference exists, the referenced index must be in the canonical
  32-byte header-defined record area; absence of a record is a reference
  rejection.

### Header

Magic: `SPPCONS1`, exactly 8 bytes.

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Schema major, must be `1` |
| 10 | 2 | Schema minor, must be `0` |
| 12 | 4 | Header size, must be `32` |
| 16 | 4 | Record count |
| 20 | 4 | Record-area byte length |
| 24 | 8 | Reserved, zero |

The record area follows exactly after the 32-byte header.

### Record

| Offset | Width | Field |
|---:|---:|---|
| 0 | 1 | Type |
| 1 | 1 | Reserved |
| 2 | 2 | Reserved |
| 4 | 4 | Payload length |
| 8 | length | Payload |

| ID | Type | Payload |
|---:|---|---|
| 0 | null | Zero bytes |
| 1 | bool | Exactly one byte: 0 or 1 |
| 2 | signed int64 | Exactly 8 bytes, two's-complement big-endian |
| 3 | float64 | Exactly 8 bytes, IEEE-754 binary64 big-endian |
| 4 | raw PHP string | Exactly payload length bytes |

### Section-length and accounting rules

The declared record-area length must equal the exact byte count following the
32-byte header. The complete Section length is exactly
`32 + recordAreaLength`, and is bounded by the 128 MiB container limit.

Aggregate payload bytes include only record payload bytes. Aggregate
record-area bytes include each 8-byte record header plus payload. These limits
are distinct. Section length includes the 32-byte header.

### PHP strings

String payloads are raw PHP bytes. No UTF-8 validation or normalization is
performed. NUL bytes are preserved. No array, object, resource, closure, or
binary type is added.

### Float behavior

The raw value is encoded as big-endian IEEE-754 binary64. The Profile 1.0
decision table is:

| Value | Status | Serialization result |
|---|---|---|
| Finite value | `RECOMMENDED_FOR_APPROVAL` | One canonical binary64 record |
| Positive zero | `RECOMMENDED_FOR_APPROVAL` | Canonical all-zero sign/mantissa/exponent bytes |
| Negative zero | `RECOMMENDED_FOR_APPROVAL` | Canonical sign-bit-only bytes |
| Positive infinity | `UNRESOLVED` | Proposal: reject until a maintainer decision approves it |
| Negative infinity | `UNRESOLVED` | Proposal: reject until a maintainer decision approves it |
| NaN | `RECOMMENDED_FOR_APPROVAL` | Reject: no canonical NaN payload |

The compiler and parser shall not normalize sign-zero or infinity. Proposed
fixtures shall be separate:

- G-14: proposed valid finite records.
- G-15: proposed valid positive zero.
- G-16: proposed valid negative zero.
- G-17: unresolved; rejection is the proposed recommendation.
- G-18: unresolved; rejection is the proposed recommendation.
- G-19: reject NaN.

### Canonical ordering and limits

- Records are sorted by type ID, then canonical raw payload bytes.
- Signed int64 and float payload sorting uses exact serialized bytes.
- Duplicate type/value records reject.
- Maximum record count: 65,536.
- Maximum aggregate payload bytes: 16 MiB.
- Maximum raw string payload: 1 MiB.
- Minimum record count area is 524,288 bytes for 65,536 zero-payload null
  records.
- Unknown type IDs reject.

## 4. SYMB

ADR-001 requires `SYMB` in every SPB 1.0 package. Its payload schema must
therefore be present even if no symbol is used. An empty SYMB payload is not
the payload schema used here: the fixed 32-byte header is mandatory, with
`symbolCount == 0` and `recordAreaLength == 0` representing an empty pool.

- `SYMB` is absent only if ADR-001 or a later approved ADR changes the
  presence rule; it is not optional in the current profile.
- A CODE Unit with a source identity must have a valid
  `sourceSymbolIndex` into category 3.
- A FUNC descriptor and parameter/Slot record must resolve category-1 or
  category-2 entries as applicable.
- Any symbol reference with no `SYMB` Section is invalid because ADR-001
  forbids absence in the package; a parser shall reject the structural package
  rather than infer the reference.

### Header

Magic: `SPPSYMB1`, exactly 8 bytes.

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Schema major, must be `1` |
| 10 | 2 | Schema minor, must be `0` |
| 12 | 4 | Header size, must be `32` |
| 16 | 4 | Symbol count |
| 20 | 4 | Record-area byte length |
| 24 | 8 | Reserved, zero |

### Record

Symbol indexes are implicit record ordinals starting at zero.

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Category |
| 4 | 4 | Name byte length |
| 8 | length | Canonical name bytes |

| ID | Category |
|---:|---|
| 1 | PHP function identity |
| 2 | PHP variable identity |
| 3 | Canonical source-path identity |

### Canonical identities

Function names:

- The encoder MUST lowercase ASCII `A-Z` to `a-z` before serialization.
- The parser must reject any stored ASCII uppercase `A-Z` in a canonical
  Function identity; it is not canonical storage.
- Identity comparison folds ASCII letters only. Folded comparison does not
  case-fold non-ASCII bytes.
- Non-ASCII bytes are compared exactly after the parser verifies the complete
  name is valid UTF-8. No Unicode normalization, NFC/NFD conversion, or Unicode
  case-folding is performed.
- The exact PHP identifier grammar for non-ASCII function-name segments is not
  established by the current approved subset. Its acceptance is therefore
  **UNRESOLVED**; the parser shall not infer a broader PHP identifier grammar.
- A canonical name contains no leading `\`, no whitespace, no control byte,
  no `/`, no `.`, no dynamic-call syntax, and no empty namespace segment.
- Namespace separators are exactly `\`, and `\\` is forbidden except as the
  separator between nonempty namespace or function-name segments.
- The exact valid segment grammar is unresolved; a proposed Profile 1.0 parser
  may restrict names to canonical UTF-8 bytes with separators in those
  positions and with no forbidden byte. This restriction is not approved.
- Names are 1-255 bytes.
- Duplicate canonical SYMB category-1 records reject. Duplicate canonical
  Function identities in multiple FUNC descriptors are
  `RECOMMENDED_FOR_APPROVAL` for rejection; this is not yet maintainer-approved.
- Deterministic sorting uses category 1, then exact canonical name bytes.

### Source-level Function name resolution

Static Call resolution is source-context dependent. The proposed mapping is:

- Fully qualified source names begin with `\` and map to the canonical name
  without that leading separator.
- Unqualified names in a namespace context first map in that namespace.
  If no namespace-local descriptor is resolved, PHP fallback behavior is
  outside the approved subset and remains unresolved.
- `namespace\name` maps relative to the source Unit's namespace.
- `use function Imported\Name;` maps the imported short name to
  `Imported\Name`.
- `use function Imported\Name as Alias;` maps `Alias` to `Imported\Name`.
- Group imports and other import forms are not established by the canonical
  contract and remain unresolved.
- PHP namespace fallback behavior remains unresolved.
- Alias case behavior remains unresolved unless the approved subset establishes
  exact PHP semantics.

ASCII letters in canonical identity comparison are folded only by the encoder
or parser's exact `A-Z -> a-z` transform. No Unicode case-folding or
normalization is performed. Non-ASCII PHP identifier bytes and their exact
grammar remain unresolved. The existing Compiler implementation is evidence
for the namespace/import resolution shapes above, not approval of a broader
PHP name-resolution contract.

Variable names:

- The canonical name is exact PHP variable text, including leading `$`.
- Comparison and sorting are byte-exact and case-sensitive.
- Variable identities require valid UTF-8 for the complete text.
- No Unicode normalization or case folding is performed.
- Names are 1-255 bytes.
- The exact PHP grammar for non-ASCII variable identifiers is unresolved.
- The canonical name must contain exactly one permitted leading `$`.
- No additional `$` character may occur in the identifier body.
- Reject `$` or namespace/dynamic syntax within the identifier, `{`, `}`, `[`,
  `]`, whitespace, control bytes, `/`, `\`, and a NUL byte.
- Variable-variable syntax reject.

Source paths:

- Package-relative slash-separated UTF-8.
- Encoding is valid UTF-8; no Unicode normalization.
- `/` is the only separator.
- Sorting uses the exact canonical path bytes stored in the SYMB record.
- No Unicode normalization or byte transformation is applied before sorting.
- The path is nonempty, has no absolute prefix, no `.` or `..` component,
  no empty component, and no trailing slash.
- Backslash bytes and control characters reject.
- Reject a drive-absolute form with either slash or backslash, including
  `C:/...` and `C:\...`, even though backslash bytes are otherwise forbidden.
- Reject UNC and device-path forms: `//server/share`, `\\server\share`,
  `\\?\...`, and `\\.\...`.
- Reject a colon in the first path component when it would encode a drive
  specification.
- Duplicate canonical paths reject.
- Sorting is by the exact canonical path bytes stored in the SYMB record.
- Valid UTF-8 is required; no Unicode normalization is performed.
- Sorting does not transform or normalize any stored byte.

The declared record-area length must equal the exact bytes after the 32-byte
header. The complete SYMB length is `32 + recordAreaLength`, with no trailing
bytes.

Recommended limits:

- Maximum symbol count: 65,536.
- Maximum name length: 255.
- Maximum aggregate record-area length: 8 MiB.
- Symbols are ordered by category, then exact canonical name bytes.

## 5. FUNC

FUNC is required only when at least one Function descriptor exists. It is
absent for a package with no Functions.

### Header

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic `SPPFUNC1` |
| 8 | 2 | Schema major, must be `1` |
| 10 | 2 | Schema minor, must be `0` |
| 12 | 4 | Header size, must be `32` |
| 16 | 4 | Function descriptor count |
| 20 | 4 | Descriptor table offset |
| 24 | 4 | Parameter table offset |
| 28 | 4 | Function Local Slot table offset |

All offsets are U32 values relative to the beginning of FUNC. No absolute
offset or CODE-relative offset is used.

### Complete layout

The layout is:

1. 32-byte Header.
2. Function Descriptor Table.
3. Parameter Table.
4. Function Local Slot Table.

For `functionCount == N`, `aggregateParameterCount == P`, and
`aggregateFunctionSlotCount == S`:

- `descriptorTableOffset = 32`
- `parameterTableOffset = 32 + 40 * N`
- `functionSlotTableOffset = parameterTableOffset + 8 * P`
- `sectionLength = functionSlotTableOffset + 4 * S`

All three header offsets must equal these checked canonical values:

- `descriptorTableOffset == 32`
- `parameterTableOffset == 32 + 40 * functionCount`
- `functionSlotTableOffset == parameterTableOffset
  + 8 * aggregateParameterCount`

Descriptor count must be nonzero in a present FUNC section. The parameter
and slot tables may be empty;
for `P == 0`, the parameter table has zero bytes and the slot table begins at
`parameterTableOffset`; for `S == 0`, the slot table has zero bytes and
`sectionLength == functionSlotTableOffset`.

`P` and `S` are derived by summing descriptor parameter counts and descriptor
Function Local Slot counts. Header offsets must agree; a descriptor cannot
declare bytes outside the exact Section boundaries.

### Function descriptor

Exactly 40 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Function index |
| 4 | 4 | SYMB symbol index |
| 8 | 2 | Required parameter count |
| 10 | 2 | Total parameter count |
| 12 | 4 | First parameter record index |
| 16 | 4 | First Function Local Slot table index |
| 20 | 4 | Function Local Slot count |
| 24 | 4 | Owner Unit ID |
| 28 | 4 | Flags |
| 32 | 8 | Reserved |

Function indexes are contiguous from zero and descriptors are sorted by index.
SYMB references must use category 1. Owner Unit ID must identify exactly one
CODE Unit. Flags must be zero and reserved bytes must be zero.

Mandatory structural invariant:

`functionSlotCount >= totalParameterCount`

This invariant applies because parameter ordinals `0` through
`totalParameterCount - 1` map to the first same-numbered Function Local Slots.

Parameter ranges and slot ranges must be non-overlapping between descriptors.
The range for Function `i` is:

- parameters: `[firstParameterRecordIndex, firstParameterRecordIndex +
  totalParameterCount)`
- slots: `[firstFunctionSlotTableIndex, firstFunctionSlotTableIndex +
  functionSlotCount)`

For zero counts, the descriptor sets the first index to the current cursor.
The range length is zero, so the cursor does not advance and no record is
claimed.

The parser shall execute this deterministic cursor algorithm:

1. Set `parameterCursor = 0`.
2. Process descriptors in ascending `functionIndex`.
3. Set `firstParameterRecordIndex = parameterCursor`.
4. Advance `parameterCursor` by `totalParameterCount`.
5. Set `slotCursor = 0`.
6. Process descriptors in ascending `functionIndex`.
7. Set `firstFunctionSlotTableIndex = slotCursor`.
8. Advance `slotCursor` by `functionSlotCount`.

At the end, `parameterCursor` must equal `aggregateParameterCount` and
`slotCursor` must equal `aggregateFunctionSlotCount`. Every descriptor range
is contiguous and non-overlapping. Zero-count ranges claim no records.

### Parameter record

Exactly 8 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Default CONS index |
| 4 | 4 | Reserved |

`0xffffffff` means required.

- Required parameters precede optional parameters.
- `requiredParameterCount <= totalParameterCount`.
- Parameter ordinals below `requiredParameterCount` must use
  `0xffffffff` as the Default CONS index.
- Parameter ordinals at or above `requiredParameterCount` and below
  `totalParameterCount` must not use `0xffffffff`.
- Every optional Default CONS index must resolve to a canonical allowed
  null/bool/int64/float64/string record.
- Optional defaults refer only to canonical null/bool/int64/float64/string
  CONS records. This scalar/null value-domain restriction is a proposed
  Profile 1.0 rule, not a consequence already approved by D-03.
- Array defaults and other PHP constant-expression defaults are excluded
  by this proposal. That exclusion remains open for maintainer approval;
  no array or expression record is defined and D-03 does not approve one.
- NaN CONS references reject.
- Maximum 256 parameters per Function is `RECOMMENDED_FOR_APPROVAL`, not
  approved.
- Maximum 65,536 aggregate parameter records is proposed.

### Function Local Slot record

Exactly 4 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | SYMB variable-symbol index |

The first `totalParameterCount` Function slots correspond to parameter ordinal
`n == slot ordinal n`. Remaining slots are additional Function-local variables.
Duplicate variable symbols reject within one Function. All parameter and slot
SYMB references use category 2.

Zero slots are valid. There is no separate per-Function slot sentinel.

### Validation

- Reject descriptor, parameter, or slot overlap and gaps.
- Reject descriptor table bytes outside
  `[32, parameterTableOffset)`.
- Reject parameter bytes outside
  `[parameterTableOffset, functionSlotTableOffset)`.
- Reject slot bytes outside
  `[functionSlotTableOffset, sectionLength)`.
- Reject trailing bytes.
- Reject invalid SYMB categories and invalid owner Units.
- Reject duplicate canonical SYMB category-1 or other duplicate canonical
  SYMB records in the profile's category rules.
- Rejecting multiple FUNC descriptors with the same canonical Function
  identity is a `RECOMMENDED_FOR_APPROVAL` structural rule, not an accepted
  rule. This proposed descriptor-level check is distinct from the broader
  `UNRESOLVED` Function Registration contract, including runtime registration
  behavior.
- Reject aggregate parameter or Local Slot overflow.
- Reject `functionSlotCount < totalParameterCount` during both structural
  descriptor validation and cross-section validation.

## 6. CODE

### Header

Magic: `SPBCODE1`, exactly 8 bytes.

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Schema major, must be `1` |
| 10 | 2 | Schema minor, must be `0` |
| 12 | 4 | Header size, must be `32` |
| 16 | 4 | Unit count |
| 20 | 4 | Function stream count |
| 24 | 4 | Total CODE section byte length |
| 28 | 4 | Reserved |

The declared length must equal the exact CODE payload length. It must be at
least 32 and at most 16 MiB. Trailing or unaccounted bytes reject.

Minimum Unit count: `UNRESOLVED`. Neither ADR-001 nor ADR-013 establishes
that every CODE payload must contain at least one Unit. A 32-byte header-only
payload with `unitCount == 0` is therefore not declared valid or invalid
without an explicit maintainer decision. This is separate from Entry Selection.

### Unit record

Exactly 32 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Unit ID |
| 4 | 4 | SYMB source-symbol index |
| 8 | 4 | Flags |
| 12 | 4 | Unit Local Slot table offset |
| 16 | 4 | Unit Local Slot count |
| 20 | 4 | Unit code offset |
| 24 | 4 | Unit code length |
| 28 | 4 | Reserved |

Bit 0 is entry-eligible. Bits 1-31 and reserved fields must be zero.

Unit IDs are contiguous from zero and assigned by canonical source identity
ordering. Unit records are sorted by Unit ID. Serialization order has no
execution meaning.

Unit Local Slot records are 4 bytes containing a SYMB category-2 index.
Duplicates reject. Count zero requires `unitSlotTableOffset == 0xffffffff`.

### Function Stream record

Exactly 32 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Function stream index |
| 4 | 4 | FUNC descriptor index |
| 8 | 4 | Owner Unit ID |
| 12 | 4 | Code offset |
| 16 | 4 | Code length |
| 20 | 8 | Reserved |
| 28 | 4 | Reserved |

Stream indexes are contiguous from zero and sorted by index. Every descriptor
has exactly one stream and every stream has exactly one descriptor and valid
owner Unit.

### Canonical layout

1. 32-byte header.
2. Unit records sorted by Unit ID.
3. Function Stream records sorted by stream index.
4. Unit Local Slot tables sorted by Unit ID.
5. Unit code streams sorted by Unit ID.
6. Function code streams sorted by stream index.

CODE-local offsets and lengths are relative to the beginning of CODE. No
padding or unaccounted gaps are permitted. Unit code length may be zero.
Function code length must be at least one.

Multiple zero-length Unit streams may share the same cursor. `tableEnd` is
the exact end of all canonical tables.

The layout cursor algorithm is:

1. With checked arithmetic, compute
   `tableEnd = 32 + (32 * unitCount) + (32 * functionStreamCount)
   + (4 * aggregateUnitSlotCount)`.
2. Reject overflow and reject `tableEnd > declaredSectionLength`.
3. Set `tableCursor = 32 + (32 * unitCount) + (32 * functionStreamCount)`.
4. Process Unit Local Slot tables in Unit ID order:
   - Count zero: `unitSlotTableOffset == 0xffffffff` and consume zero bytes.
   - Count nonzero: the Unit record offset must equal `tableCursor`;
     consume exactly `4 * slotCount` and advance `tableCursor`.
5. After all Unit Local Slot tables, require `tableCursor == tableEnd`.
6. Set `codeCursor = tableEnd`.
7. Process Unit code streams in Unit ID order:
   - Count `length == 0`: offset must equal `codeCursor`, consume zero bytes,
     and do not advance `codeCursor`.
   - Count `length > 0`: offset must equal `codeCursor`, consume exactly
     `length`, and advance `codeCursor`.
8. Process Function streams in stream-index order:
   - Require `codeLength > 0`.
   - Offset must equal `codeCursor`, consume exactly `codeLength`, and advance
     `codeCursor`.
9. Require `codeCursor == declaredSectionLength`.

All arithmetic is checked before use. The final cursor equality proves that
there are no hidden payloads or trailing bytes. The cursor/order rules prove
no gaps, overlaps, or padding in the canonical layout. `tableEnd` also proves
that every Unit Slot table is inside the table area.

Branch operands are stream-relative and targets must remain in the owning
stream.

### Section-presence invariant

ADR-001 requires exactly one outer `META`, `CONS`, `SYMB`, `CODE`, and `SIGN`
Section in every SPB 1.0 package. `CLAS`, `FUNC`, `EXCP`, and `IMPT` are
conditional at the general container level; `SMAP` is optional. The payload
schemas are required even for empty pools or streams:

- `CONS`: 32-byte header, zero record count permitted.
- `SYMB`: 32-byte header, zero symbol count permitted.
- `CODE`: 32-byte header and Unit inventory; the payload minimum is 32 bytes.
- `FUNC`: absent when `functionStreamCount == 0`; present when
  `functionStreamCount > 0`.

- If `functionStreamCount == 0`, FUNC must be absent.
- If `functionStreamCount > 0`, FUNC must be present.
- If FUNC is present, its descriptor count must equal CODE
  `functionStreamCount`.
- Every FUNC descriptor must map to exactly one CODE Function Stream.
- Every CODE Function Stream must map to exactly one FUNC descriptor.
- Stream/descriptor indexes, owner Unit IDs, and stream ownership must agree.

For Profile 1.0, `FUNC` is present if and only if the package contains one or
more Function Streams. `CLAS`, `EXCP`, and `IMPT` features and Sections are
unsupported and must not occur in a valid Profile 1.0 package; packages
containing them reject. The general container phrase "required when used"
does not permit these unsupported Profile 1.0 features or Sections.

Unknown Section handling remains governed by ADR-001: unknown mandatory
Sections reject; unknown optional Sections may be skipped only after the
directory fields, bounds, alignment, padding, and signature-manifest entry
have been validated. This specification adds no unknown-Section placement or
ordering rule.

The current container format exposes no conflict with this invariant:
section presence is determinable from the CODE stream count, and FUNC
descriptor count is part of its own fixed header.

## 7. Instructions

- Opcode: one byte.
- ULEB32 operand: canonical maximum five bytes; fifth payload byte <= `0x0f`.
- U8 operand: exactly one byte.
- Unknown opcodes and reserved operands reject.
- Truncated, overlong, or noncanonical operands reject.
- Branch targets outside the owner stream, in operand bytes, or off
  instruction boundaries reject.
- An instruction boundary is the start offset of an opcode byte.
- An operand byte is not an instruction boundary.
- The exclusive stream end offset is
  `streamCodeOffset + streamCodeLength` and is not an instruction boundary.
- A branch target must name an actual instruction start in the same owner
  stream; it may not target the exclusive stream end merely as a stream cursor.
- Stack underflow/overflow, inconsistent join heights, unreachable instructions,
  terminal successors, unsupported METHOD_CALL, and invalid references reject.
- HALT is permitted only in a Unit stream.
- Unit fallthrough semantics are unresolved below.

### Terminal opcode ownership and stack requirements

ADR-013, Profile 1.0 opcode table:

- `HALT`: permitted only in a Top-Level Unit. It is invalid in a Function
  stream. Its exact Stack Effect is `0 -> terminal`; it consumes no operand
  value. ADR-013 does not establish whether unrelated leftover values on the
  operand stack are permitted before HALT. That Stack Height precondition
  remains `UNRESOLVED`.
- `RETURN`: the `u8` operand has only flags `0` and `1`. Flag `0` means
  `0 -> terminal`; flag `1` means `1 -> terminal` and consumes one value.
  Any other flag is reserved and reject. ADR-013 does not establish an exact
  pre-terminal Stack Height beyond this Stack Effect, nor does it explicitly
  establish the allowed Unit/Function owner restriction. Those preconditions
  and RETURN owner scope remain `UNRESOLVED`.
- `THROW`: exact Stack Effect is `1 -> terminal`; it consumes one supported
  Throwable value. This is static stack-height validation only.
  No static Throwable type system is introduced. Runtime Throwable-type
  validation is separate and the approved design does
  not define a static Throwable type verifier. THROW owner scope remains
  `UNRESOLVED` where Unit-versus-Function support is not established.

No terminal rule shall infer that leftover values are valid unless the approved
section explicitly establishes the pre-terminal Stack Height.

## 8. Static verification roots

Static verification is stream-based and independent of Runtime Entry Selection.
The verifier shall:

- Decode and independently verify every non-empty Unit stream.
- Decode and independently verify every Function stream.
- Start each non-empty Unit stream at stream offset zero.
- Start each Function stream at stream offset zero with stack height zero,
  because ADR-013 establishes the Function entry height.
- Apply a proposed initial stack height of zero to Unit streams. ADR-013 does
  not explicitly establish a Top-Level Unit root height, so this rule remains
  `RECOMMENDED_FOR_APPROVAL`, not an approved consequence.
- Create no verifier state for a zero-length Unit stream.
- Reject unreachable instructions within each independently verified stream.
- Reject a branch that leaves the owner stream.

Entry flags, entry-eligible Unit counts, and any external loader selection do
not remove any Unit or Function stream from static verification coverage.

For each stream, reaching the next instruction boundary is ordinary
fallthrough. Reaching the final offset of a Unit stream is an unresolved
Unit-termination semantic and does not imply an implicit HALT. Reaching the
end of a Function stream is invalid by ADR-013, Heading "The verifier must
reject": "reachable fall-through beyond a function's code range." Terminal
instructions have no successors. HALT is Unit-only. The exact allowed
RETURN/THROW owner set remains unresolved where ADR-013 does not settle it.

## 9. Static Function Call arity

For every statically resolved Function Call, the call operand must resolve to
exactly one valid descriptor and stream:

`minimumRequiredArity <= argc <= totalParameterCount`

Also reject:

- `argc > 256`, if the proposed 256 limit is eventually approved.
- Unresolved Function references.
- Duplicate or invalid Function identities.
- Cross-identity or cross-descriptor ambiguity.

There is no dynamic callable support in Profile 1.0.

## 10. Forward-reference validation

Parsing is bounded to two explicit passes. It performs no recursive record
parsing.

### Pass 1: structural parse and registration

Parse at most the 32-byte fixed headers and declared bounded record areas:

- CONS: validate header and exact 8-byte record prefix/payload lengths;
  register canonical in-range record indexes.
- SYMB: validate header and exact 8-byte record prefixes plus names; register
  category/name identity and ordinal indexes.
- FUNC: validate header offsets, 40-byte descriptor table, 8-byte parameter
  table, 4-byte slot table, aggregate counts, and exact Section length.
- CODE: validate header, 32-byte Unit/stream records, exact range layout,
  slot tables, and complete Section length.

Pass 1 resolves no cross-section semantic reference and performs no heap
growth beyond fixed section and proposed aggregate limits.

### Pass 2: cross-reference and invariant validation

Resolve:

- FUNC symbol indexes to SYMB category 1.
- Parameter defaults to canonical CONS records.
- Function and parameter slot references to SYMB category 2.
- ownerUnitId and sourceSymbolIndex to CODE/SYMB.
- CODE CONST operands to CONS.
- LOCAL_GET/LOCAL_SET indexes to Unit or Function slot counts.
- FUNCTION_CALL operands to exactly one FUNC/SYMB identity.
- Function streams to descriptors and owner Units.

Pass 2 verifies duplicate identities, exact layouts, no gaps/overlap,
aggregate limits, instruction boundaries, branch targets, arity, stack
heights, unreachable code, and terminal instructions.

Parsing stops deterministically at the first invariant breach; it may not
retry with unbounded work.

## 11. Cross-section reference table

| Source | Reference | Destination | Validation |
|---|---|---|---|
| FUNC | symbol index | SYMB category 1 | Exactly one Function identity |
| FUNC | default | CONS | Scalar/null Profile 1.0 constant |
| FUNC | parameter slot | owner slot table | Parameter ordinal equals first-slot ordinal |
| FUNC | Local Slot | SYMB category 2 | Variable identity and uniqueness |
| FUNC | ownerUnitId | CODE Unit | Exactly one Unit |
| CODE | sourceSymbolIndex | SYMB category 3 | Canonical source path |
| CODE | Unit Slot | SYMB category 2 | Variable identity |
| CODE | CONST | CONS | In-range canonical record |
| CODE | LOCAL_GET/SET | owner slot table | Index below owner count |
| CODE | FUNCTION_CALL | FUNC/SYMB | Exactly one static identity |
| CODE | METHOD_CALL | None | Reject Profile 1.0 |
| CODE | stream | FUNC descriptor | Exactly one-to-one |

## 12. Empty and declaration-only Units

- A zero-length Unit stream is allowed only for an empty or declaration-only
  Unit.
- A HALT-only Unit stream contains one HALT byte and is allowed.
- The current Compiler rejects Top-Level executable statements. It does not
  itself generate an executable empty Unit from such statements.
- Declaration-only source files are compatible with empty Unit streams if their
  declarations are fully represented in metadata and no executable stream is
  required.
- A HALT-only Unit stream is a distinct stream and does not imply that the
  source was executable.
- No golden fixture should be described as compiler-generated unless compiler
  evidence proves the exact bytes and source shape.

## 13. Entry selection and fallthrough

Entry selection is `UNRESOLVED`:

- A package with no entry-eligible Unit.
- A package with multiple entry-eligible Units.
- Whether a non-entry-eligible Unit may ever be selected by an internal loader.
- Which loader or external actor is authorized to select the Unit ID.

Unit fallthrough is `UNRESOLVED`:

- What reaching the end of a Unit stream means.
- Whether it is normal Unit termination.
- Whether it is equivalent to an implicit HALT.
- Whether it is permitted only for empty or declaration-only Units.

ADR-013 does not settle Unit fallthrough.
Ordinary fallthrough to the next instruction boundary is not the same as
branching beyond an owner stream: the former follows the next instruction,
while the latter is invalid. A branch operand is invalid unless it names an
existing instruction boundary in the same owner stream. The exclusive final
Unit stream offset is not a branch target; it is a stream cursor and not an
instruction boundary. Ordinary final-offset fallthrough remains unresolved.
An instruction at a terminal opcode is terminal and has no successor.
An empty Unit has no instruction boundary and no verifier state.
A HALT-only Unit has one terminal opcode.
This specification does not infer that end-of-Unit means HALT.

For stable source authority, ADR-013 is
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md`:

- "Profile 1.0 opcode table", lines 48-74, defines the complete opcode list,
  operands, stack effects, and branch behavior.
- "The verifier must reject", lines 118-129, rejects Function fall-through
  beyond the code range.
- "Stack-height analysis", lines 131-133, establishes Function entry and
  terminal no-successor behavior.

## 14. Function registration

Function registration is `UNRESOLVED`:

- Package-eager versus Unit-initialized registration.
- Duplicate Function identity handling.
- Cross-Unit static Function Calls.
- Conditional declarations.
- Whether Unit serialization order affects registration.

Package-eager registration is a recommendation only, not approved behavior.

## 15. Unsupported features

CLAS, EXCP, IMPT, executable METHOD_CALL, and dynamic callable support reject
in Profile 1.0. SMAP is deferred. Unknown optional sections remain container
data and do not enable executable behavior.

## 16. Golden fixture matrix

| ID | Fixture | Result |
|---|---|---|
| G-01 | One empty Unit | Proposed valid |
| G-02 | One HALT-only Unit | Proposed valid |
| G-03 | Multiple Units | Proposed valid |
| G-04 | Multiple Units with Functions | Proposed valid |
| G-05 | Duplicate Unit source identity | Reject |
| G-06 | Duplicate FUNC descriptor identity | `RECOMMENDED_FOR_APPROVAL`: reject duplicate canonical identities |
| G-07 | Required parameters | Proposed valid |
| G-08 | Required plus optional parameters | Proposed valid |
| G-09 | Missing required call argument | Reject |
| G-10 | Too many call arguments | Reject |
| G-11 | Variadic/reference/named/unpacked | Reject |
| G-12 | Array default | Reject in Profile 1.0 until separate format approved |
| G-13 | Raw PHP string with invalid UTF-8 and NUL | Proposed valid |
| G-14 | Finite float | Proposed valid |
| G-15 | Positive zero | Proposed valid |
| G-16 | Negative zero | Proposed valid |
| G-17 | Positive infinity | UNRESOLVED; proposed rejection is the current fixture recommendation |
| G-18 | Negative infinity | UNRESOLVED; proposed rejection is the current fixture recommendation |
| G-19 | NaN | Reject |
| G-20 | Invalid branch target | Reject |
| G-21 | Truncated/noncanonical ULEB | Reject |
| G-22 | Unknown opcode | Reject |
| G-23 | HALT in Function | Reject |
| G-24 | Empty Function stream | Reject |
| G-25 | CODE exactly 16 MiB | Valid only after all internal limits pass |
| G-26 | CODE 16 MiB plus one | Reject |
