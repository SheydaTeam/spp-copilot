# SPP Serialized CONS, SYMB, FUNC, and CODE Specification

**Status:** `RECOMMENDED_FOR_APPROVAL`; draft, not accepted
**Revision:** 1.0
**Profile:** Profile 1.0

## 1. Scope

This document proposes exact payload formats for:

- `CONS`
- `SYMB`
- `FUNC`
- `CODE`

It preserves ADR-001, ADR-002, ADR-013, and ADR-014. It does not modify them.
It does not authorize implementation, VM execution, Trust Ring integration,
Native-Sodium fallback, encryption, or custom cryptography.

Signature verification is required before any semantic CODE validation.

## 2. Common binary rules

- All binary integers are unsigned big-endian unless identified as signed.
- U32 indexes and offsets use exactly four bytes.
- U64 is not used in these payload formats.
- The first record index is zero.
- Reserved bytes and unsupported flag bits are zero and reject otherwise.
- No implicit alignment padding is permitted.
- `CODE` contains no unaccounted gaps.
- Trailing bytes reject.
- Canonical record ordering is explicit below.
- Forward references are resolved only after two bounded passes.
- Every resolved artifact must satisfy every cross-section reference.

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
| 8 | length | Exact payload |

Type IDs:

| ID | Type | Payload |
|---:|---|---|
| 0 | null | Zero bytes |
| 1 | bool | Exactly one byte: `0` false or `1` true |
| 2 | signed int64 | Exactly 8 bytes, signed two's-complement big-endian |
| 3 | float64 | Exactly 8 bytes, IEEE-754 binary64 big-endian |
| 4 | raw PHP string | Exactly payload length bytes |

### PHP strings

String payloads are raw PHP bytes:

- No UTF-8 validation.
- No Unicode normalization.
- No NUL termination.
- Embedded NUL bytes are preserved.
- Payload length is exact.
- Strings of every byte sequence supported by the compiler subset are preserved.

### Floats

The binary64 value is encoded as raw big-endian IEEE-754 bytes.

- Finite values are supported.
- Positive and negative zero are supported and remain distinct.
- Positive and negative infinity are supported only if the compiler can produce
  a canonical constant entry for them.
- NaN is unsupported by serialized Profile 1.0 constants and rejects.
- Canonical float zero is preserved as all-zero or sign-bit-only bytes.
- No alternate textual float encoding is permitted.

The Compiler must reject unsupported NaN and unsupported infinity generation
at the source-to-bytecode boundary rather than silently normalizing it.

### Canonical ordering and limits

Recommended for approval:

- Records are sorted by type ID, then canonical raw payload bytes.
- Duplicate type/value records reject.
- Maximum record count: 65,536.
- Maximum record-area length: 16 MiB.
- Maximum raw string payload: 1 MiB.
- All null, bool, int64, and float64 payload lengths must match exactly.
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

Categories:

| ID | Category |
|---:|---|
| 1 | PHP function identity |
| 2 | PHP variable identity |
| 3 | Canonical source-path identity |

Class, property, dynamic callable, and namespace identities are unsupported
for Profile 1.0 symbol categories.

### Canonical identities

Function names:

- Fully qualified canonical name is required.
- Leading namespace/function separators are normalized.
- ASCII letters are case-insensitive; non-ASCII bytes are compared exactly.
- No Unicode normalization is performed.
- Names are 1-255 bytes.
- Names contain no whitespace or dynamic-call syntax.

Variable names:

- Exact PHP variable text, including leading `$`.
- Comparison is byte-exact and case-sensitive.
- Names are 1-255 bytes.
- Variable-variable syntax is unsupported.

Source paths:

- Package-relative slash-separated UTF-8 or ASCII path.
- No absolute path.
- No `.` or `..` component.
- No empty component or trailing slash.
- `/` is the only separator.
- Duplicate canonical paths reject.
- Source identity is not a PHP executable symbol.

Recommended limits:

- Maximum symbol count: 65,536.
- Maximum name length: 255 bytes.
- Maximum aggregate record-area length: 8 MiB.
- Symbols are ordered by category then canonical name bytes.

## 5. FUNC

FUNC is the canonical owner of Function metadata. A FUNC section is present
when at least one Function descriptor exists.

### Header

Magic: `SPPFUNC1`, exactly 8 bytes.

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Schema major, must be `1` |
| 10 | 2 | Schema minor, must be `0` |
| 12 | 4 | Header size, must be `32` |
| 16 | 4 | Function descriptor count |
| 20 | 4 | Descriptor table offset |
| 24 | 4 | Parameter table offset |
| 28 | 4 | Function Local Slot table offset |

The descriptor table offset is exactly 32 when descriptors exist.

### Function descriptor

Each descriptor is exactly 40 bytes:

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

The owner Unit ID must identify exactly one CODE Unit.

Supported descriptor flags:

- No Profile 1.0 Function flags are currently defined.
- The flags field must be zero.

Function indexes are contiguous from zero. Descriptor records are sorted by
Function index.

### Parameter record

Parameter records are exactly 8 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Default CONS index |
| 4 | 4 | Reserved |

`0xffffffff` means required.

Rules:

- Required parameters precede optional parameters.
- A required record cannot follow an optional record.
- `requiredParameterCount + optionalParameterCount == totalParameterCount`.
- Optional defaults must refer to canonical null/bool/int64/float64/string CONS
  records.
- NaN CONS references reject.
- Maximum 256 parameters per Function.
- Maximum 65,536 aggregate parameter records.

### Function Local Slots

Each record is exactly 4 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | SYMB variable-symbol index |

The first `totalParameterCount` Function slots correspond to parameter
ordinals in declaration order. Parameter ordinal `n` identifies slot index
`n`. Remaining slot ordinals are additional Function-local variables.

Duplicate variable symbols in one Function Slot table reject.

Recommended limits:

- Maximum 4,096 Function Local Slots per Function.
- Maximum 262,144 aggregate Function and Unit Local Slots.

### Function associations

- `SYMB` reference must use category 1.
- `ownerUnitId` must resolve in CODE.
- Every descriptor must map to exactly one CODE Function stream record.
- FUNC contains no code offset or code length.
- Every Function stream record must map to exactly one descriptor.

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

The complete serialized section is at least 32 bytes and at most 16 MiB.
The declared total length must equal `strlen(CODE payload)`.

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

Flags:

- Bit 0: entry-eligible.
- Bits 1-31: reserved and must be zero.

One or more entry-eligible Units may exist. Unit IDs are assigned deterministically
from canonical source identity ordering and are contiguous from zero.
Serialization order is Unit ID order and has no execution meaning.

Recommended limit: 4,096 Units.

### Unit Local Slot record

Each record is exactly 4 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | SYMB variable-symbol index |

Ordinal zero is the first owner-local Unit slot. Duplicate variable symbols
reject within one Unit.

For count zero, `unitSlotTableOffset` must be `0xffffffff`.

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

Rules:

- Stream indexes are contiguous from zero.
- Stream records are sorted by stream index.
- Every descriptor maps to exactly one stream.
- Every stream maps to exactly one descriptor and one owner Unit.
- Function streams cannot overlap one another or Unit streams.
- Function stream length must be at least one and at most 1 MiB.

Recommended limits:

- 4,096 Functions.
- 262,144 instructions per Function.
- 262,144 instructions per Unit.
- 1,000,000 instructions package-wide.

### Canonical layout

The CODE payload layout is:

1. 32-byte header.
2. Unit records sorted by Unit ID.
3. Function Stream records sorted by stream index.
4. Unit Local Slot tables sorted by Unit ID and slot ordinal.
5. Unit code streams sorted by Unit ID.
6. Function code streams sorted by stream index.

No padding or unaccounted gaps are permitted. A table or range beginning
immediately after the previous record or range is canonical.

CODE-local offsets and lengths use U32 and are relative to the CODE section
start. An offset or length must not exceed 16 MiB.

### Empty ranges

- Unit code length may be zero.
- A zero-length Unit stream is canonical at the next stream cursor.
- Multiple zero-length Unit streams may share the same offset; no bytes are
  occupied and no gap is inserted.
- Function code streams may not be zero-length.
- A Unit with no slots uses `0xffffffff` as the table offset.
- Function Local Slot tables are not in CODE.
- Tables and streams must not overlap.

### Unit and stream ranges

Every non-empty Unit or Function range must satisfy:

- `offset >= tableEnd`
- `offset + length <= sectionLength`
- no overlap with another range
- Unit and Function ranges sorted as canonical layout

Unit and Function stream offsets are disjoint. Branch operands are offsets
relative to the beginning of the owning stream and cannot leave that stream.

## 7. Instructions

Instructions use the ADR-013 opcode and operand registry:

- Opcode: one byte.
- ULEB32 operand: canonical maximum five bytes.
- Fifth ULEB payload byte: no more than `0x0f`.
- U8 operand: exact one byte.
- No implicit instruction alignment.

The verifier:

- Reject unknown/reserved opcodes.
- Reject truncated, overlong, and noncanonical operands.
- Reject branch targets outside the owner stream.
- Reject branch targets in operand bytes or not at instruction boundaries.
- Reject stack underflow or overflow.
- Reject inconsistent join heights.
- Reject unreachable instructions.
- Reject terminal instructions with successors.
- Reject METHOD_CALL and unsupported method/executable semantics.
- Reject HALT in Function streams.
- Permit HALT only in a Unit stream.

## 8. Cross-section reference table

| Source | Reference | Destination | Validation |
|---|---|---|---|
| CONS | N/A | N/A | Canonical records and lengths |
| SYMB | N/A | N/A | Canonical category/identity records |
| FUNC | symbol index | SYMB category 1 | Function identity |
| FUNC | parameter default | CONS | Scalar/null canonical constant |
| FUNC | parameter slot | SYMB category 2 | Slot ordinal and parameter ordinal agree |
| FUNC | Local Slot | SYMB category 2 | Variable identity and uniqueness |
| FUNC | ownerUnitId | CODE Unit | Exactly one Unit |
| CODE | sourceSymbolIndex | SYMB category 3 | Canonical source path |
| CODE | Unit Slot | SYMB category 2 | Variable identity |
| CODE | CONST operand | CONS | In-range canonical index |
| CODE | LOCAL_GET/SET | Owner slot table | Index below owner slot count |
| CODE | FUNCTION_CALL symbol | FUNC/SYMB | Statically resolved Function |
| CODE | METHOD_CALL | None | Reject Profile 1.0 |
| CODE | Function stream | FUNC descriptor | Exactly one-to-one |
| CODE | ownerUnitId | CODE Unit | Exactly one valid Unit |

## 9. Unsupported sections and features

`CLAS`, `EXCP`, `IMPT`, and executable `METHOD_CALL` are rejected in Profile
1.0. `SMAP` remains deferred. Unknown optional SPB sections remain a container
matter and do not enable executable behavior.

The Profile 1.0 package semantic verifier must reject a present unsupported
recognized section instead of silently ignoring it.

Include/Require, `global`, `$GLOBALS`, superglobals, static locals, dynamic
variable names, `get_defined_vars()`, `extract()`, and `compact()` are rejected
unless a later approved profile defines them.

## 10. Signature and execution pipeline

1. Resolve and read bounded package bytes.
2. Parse bounded structural SPB container.
3. Complete Native-Sodium preflight.
4. Verify detached package signature.
5. Parse and validate CONS/SYMB/FUNC/CODE.
6. Decode and statically verify bytecode.
7. Initialize execution context only after stages 1-6 succeed.

Raw CODE bytes may be exposed structurally before signature verification, but
no bytecode decoding or semantic validation may occur before it succeeds.

## 11. Golden fixture matrix

The following fixture IDs are normative test coverage targets, not executable
fixtures:

| ID | Fixture | Result |
|---|---|---|
| G-01 | One empty Unit | Valid |
| G-02 | One HALT-only Unit | Valid |
| G-03 | Multiple Units, deterministic IDs | Valid |
| G-04 | Multiple Units with Functions | Valid |
| G-05 | Function stream owner Unit | Valid |
| G-06 | Unit and Function Local Slots | Valid |
| G-07 | Parameter slots in declaration order | Valid |
| G-08 | Required parameters | Valid |
| G-09 | Required plus trailing optional parameters | Valid |
| G-10 | Omitted default arguments | Valid |
| G-11 | Missing required arguments | Reject |
| G-12 | Too many arguments | Reject |
| G-13 | Variadic/reference/named/unpacked | Reject |
| G-14 | Shared CONS references | Valid |
| G-15 | Raw string with invalid UTF-8 and NUL | Valid |
| G-16 | Negative zero, infinities, and finite floats | Valid/unsupported per explicit compiler behavior |
| G-17 | NaN constant | Reject |
| G-18 | Duplicate Unit source identity | Reject |
| G-19 | Duplicate Function identity | Reject |
| G-20 | Overlapping ranges | Reject |
| G-21 | Invalid Local Slot index | Reject |
| G-22 | Invalid cross-section reference | Reject |
| G-23 | Invalid branch target | Reject |
| G-24 | Truncated/noncanonical ULEB | Reject |
| G-25 | Unknown opcode | Reject |
| G-26 | HALT in Function | Reject |
| G-27 | Empty Function stream | Reject |
| G-28 | Empty-range Unit boundaries | Valid only at canonical cursor |
| G-29 | CODE exactly 16 MiB | Valid if all internal limits and ranges pass |
| G-30 | CODE 16 MiB plus one | Reject |
| G-31 | Aggregate maximum plus one | Reject |

### Minimal empty Unit fixture

The proposed CODE bytes are:

```text
Header 32 bytes:
535042434F444531  # SPBCODE1
0001              # major
0000              # minor
00000020          # header size
00000001          # unit count
00000000          # function stream count
00000040          # total length
00000000          # reserved

Unit record 32 bytes:
00000000          # Unit ID
00000000          # source-symbol index
00000001          # entry-eligible
ffffffff          # no Unit slot table
00000000          # slot count
00000040          # code offset
00000000          # code length
00000000          # reserved
```

Total length: 64 bytes. The Unit stream is empty and begins at offset 64,
which is coincident with the Unit record end. Since the stream length is zero,
no opcode byte is present.

### Minimal HALT-only Unit fixture

The minimal HALT fixture extends the Unit record with one code byte:

- Header 32 bytes.
- Unit record 32 bytes.
- Unit code stream byte `0x14`.
- Total length 65 bytes.
- Unit code offset: `64`.
- Unit code length: `1`.
- Entry flag: `1`.
- No Unit slots.
- No Function streams.

Every valid fixture must independently record complete bytes, table offsets,
stream offsets, cross-section references, instruction boundaries, and the
expected verifier outcome.
