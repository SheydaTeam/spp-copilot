# Draft Specification: Serialized CODE Section

**Status:** Proposal for maintainer review; not approved and not normative

**Scope:** R-09 serialized CODE representation and verification. It does not
authorize implementation, Runtime execution, encryption, or Phase 4.

## Revision history

| Revision | Status | Change |
|---|---|---|
| 1.0 | Draft | Initial serialized CODE payload proposal. |
| 1.1 | Draft | Added Unit/Function Local Slot descriptors, canonical SYMB variable identity references, Runtime Scope distinction, and exact revised record widths. |

## 1. Normative compatibility

This draft is compatible only in intent with:

- ADR-001: fixed 64-byte outer header, 32-byte directory entries, no
  compression/encryption, bounded sections.
- ADR-002: exact signed manifest/transcript and 82-byte SIGN envelope.
- ADR-013: Profile 1.0 opcodes, canonical ULEB, and static verifier.
- `docs/bytecode/OPCODE-REFERENCE.md`.
- ADR-014 META: no CODE metadata duplication.

The following bytes remain unchanged:

- Outer magic `SPBPKG01`.
- Header major/minor `1/0`.
- Header size `64`.
- Directory entry size `32`.
- Constant section identifier `CONS`.
- SIGN payload size `82`.
- Signing domain separator and transcript rules.

No accepted format change is proposed for the outer container or SIGN.

## 2. Section responsibilities

This proposed draft assigns responsibilities as follows:

| Section | Proposed responsibility | Existing approved evidence |
|---|---|---|
| `META` | Product/package/profile/runtime/PHP/compiler identity | ADR-014 |
| `CONS` | Serialized constant-pool entries | Existing `ConstantPool`, but exact SPB payload encoding is unresolved |
| `SYMB` | Serialized canonical symbol names and IDs, including variable identities | Existing `SymbolPool`, but exact SPB payload encoding is unresolved |
| `CLAS` | Class/method/property descriptors, if approved | ADR-013 defers executable class semantics |
| `FUNC` | Function descriptors, parameter/default metadata, Function Local Slot layout, local count, code-range association | ADR-013 function descriptor profile |
| `CODE` | Top-Level Unit descriptor, Unit Local Slot layout, and Function instruction byte streams | New proposed format; no approved serialization currently exists |
| `EXCP` | Exception-region metadata; no approved profile exists | Reserved until approved |
| `IMPT` | Native import descriptors; no approved Profile 1.0 opcode exists | Reserved until approved |
| `SMAP` | Optional source mapping | Optional; exact serialization not defined |
| `SIGN` | 82-byte detached-signature envelope | ADR-002 |

No data may be duplicated without a cross-section reference. The exact payload
encoding of `CONS`, `SYMB`, `FUNC`, `CLAS`, `EXCP`, `IMPT`, and `SMAP` remains
unresolved outside this draft and requires separate maintainer decisions or
approved serialization proposals.

### Canonical SYMB variable identity proposal

For local Slot references, SYMB must provide one canonical entry for each PHP
variable identity. The proposed logical record is:

- Symbol index: `u32be`, unique within SYMB.
- Symbol kind: `u32be`, with variable identity kind proposed as `1`.
- Canonical name length: `u32be`.
- Canonical PHP variable name, including the leading `$`.
- Reserved/flags: `u32be(0)`.

The exact PHP variable-name byte encoding and final SYMB payload layout remain
subject to maintainer approval. The invariant is not optional: every
Unit/Function Slot points to exactly one variable symbol index, and duplicate
symbol indexes or duplicate canonical variable names must reject. Slot indexes
do not replace variable identities.

## 3. CODE payload header

Proposed format version: `1.0`.

All fields are unsigned big-endian.

| Offset | Width | Name | Proposed value/range | Validation |
|---:|---:|---|---|---|
| 0 | 8 | Magic | ASCII `SPBCODE1` | Exactly equal |
| 8 | 2 | Major | `1` | Unsupported majors rejected |
| 10 | 2 | Minor | `0` in initial format | Unknown minor compatibility per approved version decision |
| 12 | 4 | Header size | `32` | Exactly 32 |
| 16 | 4 | Top-Level Unit count | `1` for MVP | Exactly one until approved otherwise |
| 20 | 4 | Function record count | `0..4096` | Must match FUNC section descriptors |
| 24 | 4 | Code byte length | Exact total bytes in instruction stream area | In-bounds; <= approved CODE limit |
| 28 | 4 | Reserved | `0` | Exactly zero |

The header is 32 bytes.

Header position and record positions are relative to the start of the CODE
section. No compression or encryption is permitted.

## 4. Top-Level Unit record

Record size: 32 bytes.

It follows the 32-byte header.

| Offset in record | Width | Name | Proposed value/range | Validation |
|---:|---:|---|---|---|
| 0 | 4 | Unit ID | `0` | Exactly zero in MVP |
| 4 | 4 | Flags | `0` | Unsupported bits reject |
| 8 | 8 | Code offset | Absolute within CODE section | >= table end and <= section size |
| 16 | 4 | Code length | `1..approved function/unit limit` | Nonzero and in-bounds |
| 20 | 4 | Unit Slot count | `0..approved local-slot limit` | Count of entries in the Unit Slot table |
| 24 | 4 | Unit Slot table offset | Absolute within CODE section | 8-byte aligned if required; in-bounds |
| 28 | 4 | Reserved | `0` | Exactly zero |

Exactly one unit record is present.

The unit code stream starts empty stack height. `HALT` is legal only as the
terminal unit instruction. `RETURN` legality remains for maintainer
specification; this draft proposes that `RETURN` is not legal in the
Top-Level Unit until a separate approved rule exists.

The Unit Slot table follows the Unit record and precedes instruction/function
tables. It contains `Unit Slot count` records. Unit Slot indexes are implicit
record ordinals, starting at zero. No separate runtime storage index is stored.

## 5. Function code record

Record size: 32 bytes.

Function records follow the unit record and precede instruction bytes.

| Offset in record | Width | Name | Proposed value/range | Validation |
|---:|---|---|---|---|
| 0 | 4 | Function index | `0..functionCount-1` | Unique; matches descriptor position |
| 4 | 4 | Symbol index | U32 index | Must exist in SYMB/FUNC descriptor |
| 8 | 8 | Code offset | Absolute within CODE section | >= table end, in-bounds |
| 16 | 4 | Code length | `1..approved function-code limit` | Nonzero, no overlap |
| 20 | 4 | Function Slot count | `0..approved local-slot limit` | Count of entries in the Function Slot table |
| 24 | 4 | Function Slot table offset | Absolute within CODE section | 8-byte aligned if required; in-bounds |
| 28 | 4 | Flags | `0` | Unsupported bits reject |

The function code stream starts empty stack height. `HALT` is invalid in every
function code stream. `RETURN` follows the approved function terminal semantics.

Duplicate function indexes or symbol indexes are rejected.

## 5A. Local Slot table records

Each Unit and Function owns a separate ordered Local Slot table.

Each table record is exactly 8 bytes:

| Offset | Width | Name | Proposed value/range | Validation |
|---:|---:|---|---|---|
| 0 | 4 | Canonical variable symbol index | U32 | Must refer to a variable identity in SYMB |
| 4 | 4 | Flags/reserved | `0` | Unsupported bits reject |

The Local Slot index is the table record ordinal:

```text
slot_index = 0, 1, 2, ..., slot_count - 1
```

No Slot record stores a Runtime value or independent variable name. It stores
only the canonical variable symbol reference and reserved flags.

Validation:

- Slot indexes must be contiguous from zero.
- Slot counts must not exceed the approved Unit/Function Local Slot limit.
- A variable symbol index must reference a variable-kind SYMB entry.
- Duplicate variable symbol references in one owner are rejected.
- The same variable symbol may appear in different Unit/Function Slot tables.
- `LOCAL_GET` and `LOCAL_SET` indexes must be below the owner Slot count.
- Unit and Function Slot tables must not overlap code ranges or each other.

SYMB must provide canonical variable identities. The exact SYMB payload remains
part of the unresolved SYMB section format, but a variable identity record must
include the exact PHP variable name, including case, and a stable symbol index.

Example logical mapping:

```text
Unit A slot 0 -> SYMB variable "$price"
Unit B slot 0 -> SYMB variable "$total"
Unit B slot 1 -> SYMB variable "$price"
```

The two `$price` references resolve to the same mutable binding when Unit A
and Unit B execute in the same active Scope. Their Unit-local indexes are
allowed to differ.

The Function Slot table follows the function record set and precedes
instruction bytes. It contains `Function Slot count` records. Function Slot
indexes are implicit record ordinals, starting at zero.

## 6. Instruction byte layout

Instruction bytes follow all unit and function records.

Each instruction is:

```text
u8 opcode
operands in ADR-013 registry order
```

No implicit alignment or padding is permitted inside code streams.

- ULEB operands are canonical unsigned 32-bit LEB128.
- Maximum ULEB encoded length is five bytes.
- Fifth payload byte is limited to `0x0f`.
- `u8` operands are exact enumerations.
- Branch operands are absolute offsets in the containing code stream.
- Branch targets must identify an instruction boundary.
- Unknown/reserved opcodes reject.
- Truncated instructions reject.
- Trailing incomplete instructions reject.
- Each code range must contain at least one instruction.

## 7. Top-Level Unit and function boundaries

The proposed layout represents:

- Exactly one Top-Level Unit.
- Zero or more function code streams.
- Entry point as unit ID `0`.
- Function code ranges disjoint from unit range and from one another.
- Code offsets absolute within the CODE section.
- Branch offsets relative to the containing unit/function code stream.

No runtime entry point name is stored in CODE; entry identification is unit
ID `0`.

This MVP proposal does not define a Top-Level Unit for modules as a set of
multiple units. Multiple top-level units require an explicit profile decision.

### Local Slot and Runtime Scope boundaries

This format makes no unit-owned Runtime variable storage:

- Unit records may contain a Unit Slot table.
- Function records may contain a Function Slot table.
- Slot indexes are owner-local and refer to canonical variable symbols.
- Runtime variable bindings belong to the active Scope/Environment.
- A Unit's Slot table is bound against the active Global or inherited Scope
  when the Unit executes.
- A Function's Slot table is bound into that invocation's Function Scope.
- Include/Require is unsupported by the current PHP subset and no CODE opcode
  is proposed here for Include/Require.

Direct execution uses the Global Scope for the PHP request. A different PHP
request uses a separate Scope. Include/Require, if approved in a later profile,
must inherit the exact active caller Scope. An included Unit must not create
an isolated Unit-owned Scope. A function include must reuse the active
Function Scope.

The following PHP features are unresolved and must be rejected unless a
separate approved specification defines them:

- `global` declarations.
- `$GLOBALS`.
- Superglobals.
- Static local variables.
- Dynamic variable names.
- `get_defined_vars()`.
- `extract()`.
- `compact()`.

## 8. Section reference validation

### Constants

- Index base: zero.
- Index width: ULEB32.
- Target: one entry in the approved serialized `CONS` payload.
- Existing format: in-memory `ConstantPool` only.
- Forward references: Allowed only if serialized `CONS` format defines exact
  resolution; no such approved format currently exists.
- Duplicate/invalid target: reject.

### Symbols

- Index base: zero.
- Target: exact symbol entry in `SYMB`.
- Forward references: accepted only if descriptors are parsed first and target
  existence is verified.
- Duplicate or unknown symbol: reject.

### Functions

- Index base: zero.
- Target: function record in CODE and matching FUNC descriptor.
- The symbol index must match.
- Forward references: proposed allowed, with a two-pass bound-checked parse.
- Arity: target parameter count and call argument count must agree with the
  approved fixed/default parameter contract.
- Recommended proposal: fixed positional arity where required parameters
  precede trailing default parameters. Variadic and named/unpacked arguments
  remain unsupported.
- Duplicate function index or symbol: reject.

### Methods

- Profile 1.0 has no executable method-call behavior.
- `METHOD_CALL` currently exists as a reserved operand contract only.
- Serialized METHOD_CALL is rejected until a method descriptor and executable
  profile are approved.

### Classes

- Class descriptors are deferred.
- No serialized property/class/index rule is proposed as executable.

### Imports

- `NATIVE_CALL` is not in Profile 1.0.
- IMPT/Native imports may not be referenced by CODE in this draft.

### Exception metadata

- No TRY opcodes are approved.
- EXCP references are rejected in Profile 1.0 CODE.

## 9. Static limits

The recommended limits from
`docs/proposals/PHASE-3-BYTECODE-RESOURCE-LIMITS-PROPOSAL.md` apply:

- CODE section 16 MiB recommended/decision required.
- Function count 4,096.
- Top-Level Unit count 1.
- Instruction count 1,000,000 package/global.
- 262,144 instructions per function.
- 1 MiB code bytes per function.
- Static stack depth 1,024.
- Call argument count 1,024.
- Constant/symbol counts 65,536.
- Local count 4,096.

The proposal marks all new values for maintainer decision. The 128 MiB
individual section limit remains the absolute container hard bound.

## 10. Signed-package validation order

The serialized CODE parser must not run before:

1. bounded SPB input resolution/read;
2. bounded structural container and META/section parsing;
3. Native-Sodium preflight;
4. detached package-signature success.

After signature success:

5. decode CODE header/tables/ranges;
6. canonical shared decoder;
7. shared static verifier;
8. execution context initialization only after success.

Structural parsing may expose bounded raw CODE bytes before signature
verification. It must not decode instructions or validate opcode semantics
before signature success.

## 11. Golden fixtures

Proposed fixtures:

1. Minimal valid Top-Level Unit:
   `SPBCODE1`, major 1, minor 0, header 32, unit count 1, function count 0,
   code byte length 1, unit offset 56, unit length 1, byte `14` HALT.
2. Minimal valid function: unit plus one function record and `CONST/RETURN`.
3. Top-Level Unit valid HALT.
4. Function containing HALT; reject.
5. Multiple functions.
6. Constant/symbol/function cross-section references.
7. Valid backward and forward branches.
8. Invalid branch target.
9. Truncated operand.
10. Noncanonical ULEB.
11. Unknown opcode.
12. Unit/function overlap.
13. Truncated or trailing bytes.
14. Duplicate function index.
15. Maximum-size boundaries.

## 12. Annotated minimal Top-Level Unit fixture

The proposed 57-byte payload is:

```text
53 50 42 43 4F 44 45 31   "SPBCODE1"
00 01                     major=1
00 00                     minor=0
00000020                  header_size=32
00000001                  unit_count=1
00000000                  function_count=0
00000001                  code_byte_length=1
00000000                  reserved=0
00000000                  unit_id=0
00000000                  unit_flags=0
0000000000000038          code_offset=56
00000001                  code_length=1
00000000                  reserved=0
14                        HALT
```

Fields account for:

- Header: 32 bytes.
- Unit record: 24 bytes.
- Code: 1 byte.
- Total: 57 bytes.

Decoded result:

- Unit 0 begins at code offset 56.
- Unit code length is 1.
- Opcode `0x14` is HALT.
- Stack state at entry is zero.
- Terminal HALT has no successor.
- No function descriptors exist.

Expected verifier result: valid only after package structural and signature
verification; HALT is legal only in this top-level context.

## 12A. Local Slot and Scope examples

### Example A — Two Units share a request Global Scope

Unit A Slot 0 refers to SYMB variable `$price`.
Unit B Slot 1 refers to SYMB variable `$price`, and Slot 0 refers to `$total`.

If both execute in the same request Scope, the two `$price` references resolve
to the same mutable binding even though their Slot indexes differ.

### Example B — Included Unit

Because Include/Require is unsupported by the current PHP subset, this example
is non-executable in the current profile. If later approved, the included Unit
Slot 0 for `$price` and Slot 1 for `$result` must resolve against the caller's
active Scope and writes must be visible to the caller.

### Example C — Include inside a Function

If later approved, the included Unit must inherit the Function Scope. It must
not create a Unit-owned Scope or a Global-Scope binding for ordinary locals.

### Example D — Separate Function invocations

Two invocation frames may both use Function Slot 0 for `$price`, but each
Function activation binds it to a separate ordinary-local variable cell.

### Example E — Same Unit in separate request scopes

The Unit Slot table remains unchanged. Slot bindings are recreated against
the current request Scope, and values must not persist across unrelated
requests.

## 13. Versioning and evolution

- Major 1/minor 0 proposed.
- Unsupported major rejects.
- Minor compatibility requires a maintainer-approved compatibility decision.
- No unknown records or extension flags are proposed in this MVP.
- Reserved fields must be zero.
- Unsupported flags reject.
- A future format requires explicit profile/SPB compatibility approval.

## 14. Proposed rejection matrix

| Mutation | Required rejection layer |
|---|---|
| CODE section length/offset/range/overlap | Structural SPB/container parser |
| Missing unit record or wrong unit count | CODE structural parser |
| HALT in function code | Canonical Bytecode Verifier |
| HALT in top-level with trailing instruction | Canonical Bytecode Verifier |
| Unknown opcode | Canonical Bytecode Verifier |
| Truncated/noncanonical ULEB | Canonical Decoder |
| Invalid branch target | Canonical Verifier |
| Invalid constant/symbol/function reference | Canonical Verifier |
| Valid signed package, malformed CODE | Signature succeeds; verifier rejects |
| Unsigned package or invalid signature | Reject before CODE semantic validation |

## 15. Specification traceability

| Rule | Authority/status | Existing implementation |
|---|---|---|
| 64-byte header/32-byte directory | ADR-001 accepted | Implemented container |
| Unknown optional section ordering | Spec 1.1 proposed/maintainer-reviewed | Implemented container |
| SIGN 82 bytes | ADR-002 accepted | Implemented |
| Opcode IDs/operand types | ADR-013 accepted | OpcodeRegistry/OperandCodec |
| HALT top-level only | ADR-013 accepted; serialized unit form unresolved | BytecodeVerifier rejects function HALT |
| CODE format | Unresolved | No serializer |
| Constant/Symbol/function serialized payload | Unresolved | In-memory pools/descriptors only |
| Static limits | Unresolved | Partial no-count bounds |
| Runtime execution limits | Phase 4 unresolved | No Runtime |
