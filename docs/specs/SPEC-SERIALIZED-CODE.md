# SPP Serialized CONS, SYMB, FUNC, and CODE Specification

**Status:** `RECOMMENDED_FOR_APPROVAL`; draft, not accepted
**Revision:** 1.1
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
- Trailing bytes reject unless the Section explicitly permits none.
- Canonical record ordering is explicit below.
- All section lengths are exact and are checked without overflow.
- No unbounded recursion or allocation is permitted while parsing.

## 3. CONS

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

- G-16-FINITE: valid finite records.
- G-16-POSZERO: proposed valid positive zero.
- G-16-NEGZERO: proposed valid negative zero.
- G-16-POSINF: unresolved, either rejected or accepted only after explicit approval.
- G-16-NEGINF: unresolved, either rejected or accepted only after explicit approval.
- G-17-NAN: reject.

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

- Store the fully qualified canonical PHP function name with no leading
  namespace separator.
- For duplicate identity comparison, ASCII letters are case-insensitive;
  non-ASCII bytes are compared exactly.
- No Unicode normalization or case folding is performed.
- Names are valid raw canonical text, 1-255 bytes, contain no whitespace,
  namespace separator at the start, or dynamic-call syntax.
- Duplicate canonical Function identities reject.
- Deterministic sorting uses category 1, canonical name bytes. The sort key
  does not apply ASCII case folding; identity canonicalization must already
  produce the canonical lowercase-ASCII form for ASCII letters.

Variable names:

- Exact PHP variable text, including leading `$`.
- Comparison and sorting are byte-exact and case-sensitive.
- Names are 1-255 bytes.
- Variable-variable syntax reject.

Source paths:

- Package-relative slash-separated UTF-8.
- Encoding is valid UTF-8; no Unicode normalization.
- `/` is the only separator.
- The path is nonempty, has no absolute prefix, no `.` or `..` component,
  no empty component, and no trailing slash.
- Backslash bytes and control characters reject.
- Duplicate canonical paths reject.
- Sorting is exact normalized UTF-8 bytes.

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

Both header offset fields must equal these values. Descriptor count must be
nonzero in a present FUNC section. The parameter and slot tables may be empty;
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

Parameter ranges and slot ranges must be non-overlapping between descriptors.
The range for Function `i` is:

- parameters: `[firstParameterRecordIndex, firstParameterRecordIndex +
  totalParameterCount)`
- slots: `[firstFunctionSlotTableIndex, firstFunctionSlotTableIndex +
  functionSlotCount)`

For zero counts, the corresponding first index may be `0xffff` or the first
following ordinal? The zero-count canonical rule is: for `totalParameterCount
== 0`, `firstParameterRecordIndex == 0`; for `functionSlotCount == 0`,
`firstFunctionSlotTableIndex == 0` if no global preceding slots; otherwise it
equals the next slot ordinal. A descriptor with count zero shall not have a
range containing records.

### Parameter record

Exactly 8 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Default CONS index |
| 4 | 4 | Reserved |

`0xffffffff` means required.

- Required parameters precede optional parameters.
- `requiredParameterCount <= totalParameterCount`.
- Optional defaults refer only to canonical null/bool/int64/float64/string
  CONS records in Profile 1.0.
- Array defaults and other PHP constant-expression defaults are excluded
  unless and until a separate format decision is approved.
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
- Reject invalid SYMB categories, duplicate identities, invalid owner Units,
  missing stream mappings, and duplicate Function identities.
- Reject aggregate parameter or Local Slot overflow.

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
the exact end of all canonical tables. Every non-empty range starts at or
after `tableEnd`, ends before or at `sectionLength`, and does not overlap
another range or table.

Branch operands are stream-relative and targets must remain in the owning
stream.

## 7. Instructions

- Opcode: one byte.
- ULEB32 operand: canonical maximum five bytes; fifth payload byte <= `0x0f`.
- U8 operand: exactly one byte.
- Unknown opcodes and reserved operands reject.
- Truncated, overlong, or noncanonical operands reject.
- Branch targets outside the owner stream, in operand bytes, or off
  instruction boundaries reject.
- Stack underflow/overflow, inconsistent join heights, unreachable instructions,
  terminal successors, unsupported METHOD_CALL, and invalid references reject.
- HALT is permitted only in a Unit stream.
- Unit fallthrough semantics are unresolved below.

## 8. Static Function Call arity

For every statically resolved Function Call, the call operand must resolve to
exactly one valid descriptor and stream:

`minimumRequiredArity <= argc <= totalParameterCount`

Also reject:

- `argc > 256`, if the proposed 256 limit is eventually approved.
- Unresolved Function references.
- Duplicate or invalid Function identities.
- Cross-identity or cross-descriptor ambiguity.

There is no dynamic callable support in Profile 1.0.

## 9. Forward-reference validation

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

## 10. Cross-section reference table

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

## 11. Empty and declaration-only Units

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

## 12. Entry selection and fallthrough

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

## 13. Function registration

Function registration is `UNRESOLVED`:

- Package-eager versus Unit-initialized registration.
- Duplicate Function identity handling.
- Cross-Unit static Function Calls.
- Conditional declarations.
- Whether Unit serialization order affects registration.

Package-eager registration is a recommendation only, not approved behavior.

## 14. Unsupported features

CLAS, EXCP, IMPT, executable METHOD_CALL, and dynamic callable support reject
in Profile 1.0. SMAP is deferred. Unknown optional sections remain container
data and do not enable executable behavior.

## 15. Golden fixture matrix

| ID | Fixture | Result |
|---|---|---|
| G-01 | One empty Unit | Proposed valid |
| G-02 | One HALT-only Unit | Proposed valid |
| G-03 | Multiple Units | Proposed valid |
| G-04 | Multiple Units with Functions | Proposed valid |
| G-05 | Duplicate Unit source identity | Reject |
| G-06 | Duplicate Function identity | Reject |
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
