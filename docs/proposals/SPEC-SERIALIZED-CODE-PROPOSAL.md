# Draft Specification: Coordinated CONS, SYMB, FUNC, and CODE Sections

**Status:** Historical proposal. The canonical normative document is
`docs/specs/SPEC-SERIALIZED-CODE.md`. Binary layouts there are recommendations
until approved by the maintainer.

**Status:** `RECOMMENDED_FOR_APPROVAL`; draft, not approved and not normative

**Scope:** R-09 serialized bytecode and the coordinated Profile 1.0 section
formats. It does not authorize implementation, Runtime execution,
encryption, or Phase 4.

## Revision history

| Revision | Date | Status | Change |
|---|---|---|---|
| 1.0 | 2026-12-05 | Draft | Initial serialized CODE payload |
| 1.1 | 2026-12-05 | Draft | Added Unit/Function Local Slots and Scope |
| 1.2 | 2026-12-06 | Recommended for approval | Added coordinated CONS/SYMB/FUNC/CODE layouts, exact widths, cross-references, limits, and fixture matrix |


## 1. Normative compatibility

This proposal preserves:

- ADR-001: 64-byte header, 32-byte directory entries, canonical `CONS`,
  256 MiB package maximum, 128 MiB individual-section maximum.
- ADR-002: exact detached-signature transcript and 82-byte SIGN envelope.
- ADR-013: opcode IDs, operands, stack effects, HALT top-level rule.
- ADR-014: META and compiler build identity.
- Native-Sodium-only verification and no Trust Ring integration.
- Encryption-disabled and no-VM implementation boundaries.

No byte or field in this proposal changes an accepted ADR.

## 2. Common encoding rules

- All integer fields are unsigned big-endian unless explicitly marked.
- Signed integer constants use 64-bit two's-complement big-endian encoding.
- Integers are bounded before conversion or allocation.
- Index base is zero.
- All records use no implicit alignment padding.
- Reserved fields are zero and unsupported flags are rejected.
- Empty variable-length tables are allowed only where the count field is zero.
- Duplicate canonical identities are rejected.
- Trailing bytes are rejected.
- All section lengths must remain within the 128 MiB container hard bound.
- Semantic CODE validation starts only after successful package signature
  verification.

## 3. CONS section

### Header

Magic: `SPPCONS1` (8 bytes).

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Major, must equal `1` |
| 10 | 2 | Minor, must equal `0` |
| 12 | 4 | Header size, must equal `32` |
| 16 | 4 | Constant record count |
| 20 | 4 | Record/table payload bytes after the 32-byte header |
| 24 | 8 | Reserved, all zero |

Header size: 32 bytes.

### Record format

Each record has an 8-byte prefix followed by its payload:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 1 | Constant type |
| 1 | 1 | Reserved |
| 2 | 2 | Reserved |
| 4 | 4 | Payload length |

The constant type values are:

| Type ID | Value |
|---:|---|
| 0 | null |
| 1 | bool |
| 2 | signed int64 |
| 3 | float64 |
| 4 | UTF-8 string |

Payload encoding:

- null: zero bytes.
- bool: exactly one byte, only `0` or `1`.
- int64: exactly eight bytes, signed two's-complement big-endian.
- float64: exactly eight bytes, IEEE 754 binary64 big-endian.
- string: exact UTF-8 bytes, no NUL termination, with no normalization claim.

Proposed limits:

- Maximum constant count: 65,536.
- Maximum aggregate payload bytes: 16 MiB.
- Maximum individual string: 1 MiB.
- Null/bool/int/float payload lengths are exact.

Duplicate behavior:

- The Compiler may intern duplicate values but the serialized pool must contain
  exactly one canonical record per value.
- First-seen record index is the canonical index.
- A second identical record is rejected rather than merged by the reader.
- NaN and IEEE negative-zero float encodings are not canonical and reject.
- Canonical float string representation is one binary64 big-endian value.
- No array/object/resource/closure constant type is supported.

## 4. SYMB section

### Header

Magic: `SPPSYMB1` (8 bytes).

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Major, must equal `1` |
| 10 | 2 | Minor, must equal `0` |
| 12 | 4 | Header size, must equal `32` |
| 16 | 4 | Symbol count |
| 20 | 4 | Symbol payload bytes after header |
| 24 | 8 | Reserved |

Header size: 32 bytes.

### Record format

Each record is:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Symbol index |
| 4 | 2 | Symbol category |
| 6 | 2 | Name length |
| 8 | name length | Canonical name bytes |

The Profile 1.0 categories are:

| Category ID | Identity |
|---:|---|
| 1 | PHP function or static function-call target |
| 2 | PHP variable identity, including leading `$` |
| 3 | Source file identity only, not a PHP executable symbol |

Profile 1.0 rejects method, class, property, namespace, and dynamic-name
categories.

Name rules:

- Function names: 1-255 UTF-8 bytes, no leading slash, no whitespace, no
  dynamic callable syntax. Fully qualified canonical names are required.
- Variable names: exactly one leading `$`, 1-254 additional bytes, no `{`,
  `}`, `[`, `]`, or whitespace.
- Source identity names are exact canonical package-relative source paths,
  slash-separated, 1-255 UTF-8 bytes, no absolute path or `.`/`..` component.
- Symbol indexes are contiguous from zero.
- Symbol records are ordered by symbol index.
- Function duplicate identity uses exact ASCII case-insensitive comparison for
  ASCII letters and exact comparison for non-ASCII bytes.
- Variable duplicate identity uses exact bytes, including case.
- Source identity duplicate comparison uses exact canonical path bytes.

The proposed limits are 65,536 symbols, 255 bytes per name, and 8 MiB aggregate
symbol bytes.

## 5. FUNC section

FUNC is present only when one or more functions exist.

### Header

Magic: `SPPFUNC1` (8 bytes).

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Major, must equal `1` |
| 10 | 2 | Minor, must equal `0` |
| 12 | 4 | Header size, must equal `32` |
| 16 | 4 | Function descriptor count |
| 20 | 4 | Parameter table offset |
| 24 | 4 | Local Slot table offset |
| 28 | 4 | Reserved |

Header size: 32 bytes.

### Function descriptor

Each descriptor is exactly 40 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Function index |
| 4 | 4 | SYMB function symbol index |
| 8 | 4 | Parameter table index, base zero |
| 12 | 2 | Parameter count |
| 14 | 2 | Required parameter count |
| 16 | 4 | Function Local Slot table index |
| 20 | 4 | Function Local Slot count |
| 24 | 4 | CODE function stream index |
| 28 | 4 | Flags |
| 32 | 8 | Reserved |

All descriptor indexes and counts are contiguous and unique.

Flags:

- Bit 0: weak/strict source module mode already carried by call instructions.
- All other bits reserved and must be zero.

The descriptor reserves no type metadata. Parameter type metadata is not
executable in Profile 1.0 and must not be serialized as accepted semantics.

The 4-byte `parameter table index` is the ordinal of the first 8-byte
parameter record in the parameter table. Zero is valid. Parameter count may be
zero. For a zero parameter count, `parameterTableIndex == 0`.

The 4-byte `Local Slot table index` is the ordinal of the first 4-byte Local
Slot record. The slot count may be zero.

### Parameter table

After all function descriptors, records begin at the header's
`parameterTableOffset`. Each record is exactly 8 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | SYMB variable-symbol index for parameter identity |
| 4 | 4 | Default CONS index, or `0xffffffff` for required |

Validation:

- Required parameters come before optional parameters.
- A required record has no default and `requiredCount` counts it.
- An optional record must reference one of the supported scalar/null CONS types.
- Optional/default parameter tables may not reference float NaN or negative-zero.
- Parameter count equals `requiredCount + optionalCount`.
- A required parameter may not follow an optional parameter.
- Parameter names are canonical variable identities.
- Maximum 256 parameters per Function.
- Maximum 65,536 aggregate parameter records.

### Function Local Slot table

The table starts at `localSlotTableOffset`. Each record is 4 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | SYMB variable-symbol index |

No duplicate variable symbol is permitted in one Function Slot table.
The ordinal is the owner-local slot index used by `LOCAL_GET` and `LOCAL_SET`.
Maximum 4,096 slots per Function and 262,144 aggregate slots.

### Descriptor limits

- Maximum 4,096 Function descriptors.
- Function descriptor count equals the contiguous CODE function stream count.
- `symbolIndex` must refer to category 1.
- `codeStreamIndex` must refer to exactly one CODE function stream record.
- Duplicate function index or symbol index rejects.
- No variadic, reference, named, or unpacked parameter is represented.

## 6. CODE section

CODE is required and owns all Unit descriptors and instruction ranges.

### Header

Magic: `SPBCODE1` (8 bytes).

| Offset | Width | Field |
|---:|---:|---|
| 0 | 8 | Magic |
| 8 | 2 | Major, must equal `1` |
| 10 | 2 | Minor, must equal `0` |
| 12 | 4 | Header size, must equal `32` |
| 16 | 4 | Unit record count |
| 20 | 4 | Function stream record count |
| 24 | 4 | Instruction stream bytes |
| 28 | 4 | Reserved |

Header size: 32 bytes.

### Unit record

Each Unit record is exactly 48 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Unit ID |
| 4 | 4 | Flags |
| 8 | 16 | Source identity digest |
| 24 | 8 | Code offset |
| 32 | 4 | Code length |
| 36 | 4 | Unit Local Slot count |
| 40 | 4 | Unit Local Slot table offset |
| 44 | 4 | Reserved |

Flag bit 0 is designated entry. All other bits are reserved and must be zero.

Source identity digest is the first 16 bytes of SHA-256 over
`ASCII("SPP-SOURCE-UNIT-V1") || 0x00 || UTF-8 canonical package-relative source
path`. Unit IDs are unique and contiguous from zero.

At least one entry Unit is required. Unit order is canonical serialization
order and has no runtime execution meaning.

### Unit Local Slot table

Each record is exactly 8 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | SYMB variable-symbol index |
| 4 | 4 | Reserved |

The ordinal is the Unit-local slot index. Duplicate variable symbols in one
Unit reject. The table may be empty. Maximum 4,096 slots per Unit and 262,144
aggregate slots.

### Function stream record

Each record is exactly 32 bytes:

| Offset | Width | Field |
|---:|---:|---|
| 0 | 4 | Function stream index |
| 4 | 4 | FUNC function descriptor index |
| 8 | 8 | Code offset, absolute within CODE |
| 16 | 4 | Code length |
| 20 | 4 | Flags |
| 24 | 8 | Reserved |

Flags must be zero in Profile 1.0.

The function stream index is contiguous from zero and matches FUNC's
`codeStreamIndex`. The function descriptor symbol and CODE stream must agree
through FUNC/SYMB cross-reference validation.

### Table and instruction layout

The layout is:

1. 32-byte CODE header.
2. Unit records.
3. Function stream records.
4. Unit Local Slot tables.
5. Function instruction streams.

The exact Unit and Function code ranges are absolute offsets from the start of
CODE. Tables and code ranges must not overlap. No padding is permitted inside
instruction streams. Alignment padding is not permitted between tables/ranges;
canonical layout places the next table/range immediately after the previous
record or stream.

Every code range length is bounded by 1 MiB. Instruction streams must contain
at least one instruction unless the stream owner is an approved empty Unit.
Function streams may not be empty. Unit streams may be empty.

Maximum complete CODE section length is exactly 16 MiB. 16 MiB is accepted;
16 MiB plus one byte rejects.

### Instruction layout

Each instruction is the opcode byte followed by operands in ADR-013 order:

- ULEB32 canonical maximum five bytes.
- Fifth payload byte is at most `0x0f`.
- `u8` operands are exact enum/flag values.
- No alignment or implicit padding is permitted.
- Branch operands are absolute byte offsets within the same Unit or Function
  stream.
- Every branch target must identify an instruction boundary.
- Unknown opcodes, truncation, trailing bytes, and noncanonical ULEB reject.

Top-Level policy is in the R-08 companion proposal:

- `HALT` may terminate a Unit.
- `HALT` is invalid in Function streams.
- `RETURN` is invalid in a Top-Level Unit.
- Empty Units are valid.
- Fallthrough to the end of a Unit is valid.
- Instructions after a terminal instruction are unreachable.
- `METHOD_CALL` is rejected.

## 7. Cross-section reference validation

All references are two-pass and bounded. Two-pass parsing may determine forward
targets, but a valid artifact is not returned until every reference resolves.

| Source | Operand/reference | Destination | Validation |
|---|---|---|---|
| CONS | Constant record index | CONS | Index in range; type and payload canonical |
| SYMB | Symbol index | SYMB | Index in range and category exact |
| FUNC | Function symbol | SYMB category 1 | Exact function identity |
| FUNC | Default constant | CONS | Scalar/null constant; not NaN/negative-zero |
| FUNC | Parameter local identity | SYMB category 2 | Canonical variable identity |
| FUNC | Local Slot identity | SYMB category 2 | Canonical variable identity; no duplicate |
| CODE | Unit source identity | SYMB category 3 | Canonical source path identity |
| CODE | Unit Local Slot identity | SYMB category 2 | Canonical variable identity |
| CODE | `CONST` operand | CONS | In-range constant record |
| CODE | `LOCAL_GET/LOCAL_SET` | Unit/FUNC Slot table | Local index below owner slot count |
| CODE | `FUNCTION_CALL` symbol | FUNC/SYMB | Symbol category 1; descriptor and stream match |
| CODE | `METHOD_CALL` | None | Rejected in Profile 1.0 |
| CODE | Function stream association | FUNC descriptor | Exact one-to-one stream index |
| CODE | Unit association | CODE Unit record | Unique and valid Unit ID |

## 8. Unsupported executable sections

Profile 1.0:

- `CLAS`: `REJECTED`.
- `EXCP`: `REJECTED`.
- `IMPT`: `REJECTED`.
- `SMAP`: `DEFERRED`; exact format is unapproved. A present SMAP is not
  silently interpreted as executable or ignored as an unknown payload.

`NATIVE_CALL`, class/property opcodes, array/object opcodes, closures,
exception-region opcodes, and type-check opcodes remain unassigned or deferred.
No new opcode is added by this proposal.

## 9. Validation pipeline

1. Resolve and read bounded SPB bytes.
2. Parse the structural container and locate bounded raw sections.
3. Complete Native-Sodium preflight.
4. Verify the detached package signature.
5. Parse CONS/SYMB/FUNC/CODE cross-section structure.
6. Decode instructions with the canonical shared decoder.
7. Run static verification, cross-reference, stack, and resource checks.
8. Initialize execution context only after every prior stage succeeds.

Raw CODE bytes may be exposed structurally before signature verification, but
must not be decoded or semantically validated before it succeeds.

## 10. Binary fixture matrix

Fixtures below are proposal examples only; no executable fixture or test is
authorized by this document.

| ID | Fixture | Required result |
|---|---|---|
| F-01 | One Unit, no Functions | Valid empty or HALT-only stream |
| F-02 | Multiple Units | Valid, unique contiguous IDs, at least one entry |
| F-03 | Multiple Units with Functions | Valid one-to-one FUNC/CODE streams |
| F-04 | Units sharing constants | Valid duplicate values in one CONS pool, no duplicate records |
| F-05 | Required parameter function | Valid descriptor; requiredCount=totalCount |
| F-06 | Required plus trailing optional parameters | Valid defaults from CONS |
| F-07 | Omitted optional argument call | Valid if argc >= required and <= total |
| F-08 | Missing required argument call | Reject call arity |
| F-09 | Too-many argument call | Reject call arity |
| F-10 | Variadic/reference/named/unpacked | Reject |
| F-11 | Unit Local Slots | Valid slot-to-SYMB-variable mapping |
| F-12 | Function Local Slots | Valid slot-to-SYMB-variable mapping |
| F-13 | Duplicate Unit identity | Reject |
| F-14 | Duplicate Function identity | Reject |
| F-15 | Overlapping code ranges | Reject |
| F-16 | Top-Level HALT | Valid terminal |
| F-17 | Function HALT | Reject |
| F-18 | Invalid Local Slot index | Reject |
| F-19 | Invalid CONS/SYMB/FUNC reference | Reject |
| F-20 | Invalid branch target | Reject |
| F-21 | Truncated/noncanonical ULEB | Reject |
| F-22 | Unknown opcode | Reject |
| F-23 | Trailing CODE bytes | Reject |
| F-24 | CODE exactly 16 MiB | Valid only if all internal limits and ranges permit |
| F-25 | CODE 16 MiB plus one | Reject |
| F-26 | Every aggregate resource boundary | Valid at maximum, reject maximum plus one |

### Minimal HALT-only Unit fixture

The proposed CODE section layout for one empty Unit with no slots and one HALT
is:

```text
32-byte header
48-byte Unit record
4-byte slot? none
1-byte HALT
```

Expected total: 81 bytes. The 32-byte header declares:

- magic `SPBCODE1`
- major `1`
- minor `0`
- header size `32`
- Unit count `1`
- Function stream count `0`
- instruction stream bytes `1`
- reserved `0`

The Unit record declares:

- Unit ID `0`
- entry flag `1`
- source identity digest
- code offset `80`
- code length `1`
- Local Slot count `0`
- Local Slot table offset `80`
- reserved `0`

Final byte at offset 80 is `0x14`. No Unit or Function Slot table follows. The
candidate fixture total is independent of source digest bytes, which must be a
fixed 16-byte SHA-256 prefix.

## 11. Maintainer decisions

Approval is required for:

- exact CONS float/int canonical representations;
- exact SYMB category inventory and name normalization;
- exact CODE source identity path model;
- entry-flag placement and multiple entry Units;
- Unit fallthrough and top-level HALT/empty behavior;
- top-level RETURN rejection;
- Include/Require rejection;
- exact resource-limit values;
- whether SMAP presence is accepted or rejected in Profile 1.0;
- all binary field widths and record sizes above.
