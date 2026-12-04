# ADR-013: Initial Bytecode Profile and Validation Contract

- **Status:** Accepted
- **Decision:** Approved by the maintainer on 2026-12-04
- **Scope:** Phase 2 instruction profile; not the SPB container or VM

## Context

`BYTECODE-SPEC.md` gives a conceptual opcode inventory but says that the
executable Phase 2 profile and numeric IDs are defined by
`ADR-004-bytecode-and-validation.md`. That ADR is absent; the existing
`ADR-004-PUBLIC-KEY-ROTATION.md` is unrelated. Phase 2 prohibits choosing
numeric IDs or operand layouts ad hoc.

The current IR is a conservative foundation. It includes nodes whose full PHP
semantics are not yet represented. Code generation must reject such nodes
instead of silently dropping them.

## Problem

Phase 2 cannot implement an interoperable opcode registry, operand codec,
verifier, generator, or disassembler without an approved profile.

## Options

1. Define the complete conceptual instruction inventory now, including
   arrays, objects, native calls, closures, exceptions, and classes.
2. Freeze a small executable profile for expressions, locals, calls, and
   branches; defer instructions whose exact semantics are not yet approved.
3. Use parser/IR-specific ad hoc opcodes and revise them when the VM is built.

## Recommendation

Choose option 2. Numeric IDs are stable `uint8` values. Each instruction is an
opcode byte followed by the exact operands in the table below. Unsigned
operands use canonical unsigned LEB128; signed integer constants use the
constant pool's tagged encoding and are referenced by unsigned LEB128 index.
Instruction offsets and branch destinations are byte offsets from the start of
the containing function code stream. Branches must target instruction
boundaries.

The Phase 2 profile initially admits only opcodes with semantics listed here.
Unlisted conceptual instructions are reserved and rejected if encountered.
No SPB serialization or runtime dispatch is introduced in Phase 2.

### Profile 1.0 opcode table

Stack notation uses `n -> m`; values are VM operands. `LOCAL_SET` consumes the
top value and stores it. Assignment expressions must duplicate the value before
storing when a result is needed.

| ID | Mnemonic | Operands | Stack | Control flow and validation |
|---:|---|---|---|---|
| `0x00` | `NOP` | none | `0 -> 0` | Fall through |
| `0x01` | `CONST` | constant index: ULEB128 | `0 -> 1` | Index must exist |
| `0x02` | `LOCAL_GET` | local index: ULEB128 | `0 -> 1` | Index must be below declared local count |
| `0x03` | `LOCAL_SET` | local index: ULEB128 | `1 -> 0` | Index must be below declared local count |
| `0x04` | `DUP` | none | `1 -> 2` | Requires one stack value |
| `0x05` | `POP` | none | `1 -> 0` | Requires one stack value |
| `0x06` | `ADD` | none | `2 -> 1` | PHP-compatible behavior only for analyzer-approved operands |
| `0x07` | `SUB` | none | `2 -> 1` | Same numeric domain as `ADD` |
| `0x08` | `MUL` | none | `2 -> 1` | Same numeric domain as `ADD` |
| `0x09` | `DIV` | none | `2 -> 1` | Division by zero maps to the specified deterministic runtime exception |
| `0x0A` | `CONCAT` | none | `2 -> 1` | Both operands use the defined string-conversion subset |
| `0x0B` | `EQ` | comparison mode: `u8` | `2 -> 1` | Mode `0` is approved loose equality; all other values invalid |
| `0x0C` | `IDENTICAL` | none | `2 -> 1` | PHP strict identity for the supported value subset |
| `0x0D` | `LT` | none | `2 -> 1` | Approved numeric/string comparison subset only |
| `0x0E` | `JUMP` | absolute byte offset: ULEB128 | `0 -> 0` | No fall-through; target must be an instruction boundary |
| `0x0F` | `JUMP_IF_FALSE` | absolute byte offset: ULEB128 | `1 -> 0` | Pops condition; target and fall-through must be valid boundaries |
| `0x10` | `FUNCTION_CALL` | symbol index: ULEB128, argument count: ULEB128, call-site mode: `u8` | `argc -> 1` | Mode `0` weak, `1` strict; no other mode valid |
| `0x11` | `METHOD_CALL` | symbol index: ULEB128, argument count: ULEB128, call-site mode: `u8` | `receiver + argc -> 1` | Same call-site typing modes; method symbol must exist |
| `0x12` | `RETURN` | value flag: `u8` | `0 or 1 -> terminal` | Flag must be 0 or 1; flag 1 consumes one value |
| `0x13` | `THROW` | none | `1 -> terminal` | Consumes one supported Throwable value |
| `0x14` | `HALT` | none | `0 -> terminal` | Permitted only for a top-level unit |

This table deliberately does not assign IDs to `ARRAY_*`, `OBJECT_NEW`,
`PROPERTY_*`, `NATIVE_CALL`, `CLOSURE_CREATE`, `TRY_*`, or `TYPE_CHECK`. Their
names remain conceptual until their operand layout, stack behavior, type/value
semantics, and tests are reviewed. Such IR constructs must fail code generation
with a specific diagnostic in the initial profile.

### Operand encoding rules

- ULEB128 encodings must be shortest-form canonical and at most five bytes for
  32-bit indexes/offsets.
- Reject overflow, overlong encodings, truncation, and values beyond the
  associated section/function bounds.
- One-byte enums and flags accept only enumerated values.
- Branch targets are absolute byte offsets within one function code stream.
- No implicit padding, alignment, or trailing bytes are permitted.
- The Phase 2 bytecode artifact is an in-memory/inspection representation;
  SPB's section/container encoding remains a later phase.

### Function descriptor profile

Phase 2 descriptors contain stable symbol ID, fully qualified name, ordered
parameter descriptors, optional type/default metadata, local count, code
offset/length, return type, and source range. Code ranges must be disjoint and
contained in the function code stream. Defaults are constants only in profile
1.0. References, variadics, named-argument behavior, and unapproved type
semantics are rejected.

Class descriptors may be modeled in IR for inspection, but code generation
must reject class/member execution until `OBJECT_NEW`, property/method
dispatch, visibility, inheritance, and static semantics have approved opcodes
and executable contracts. A descriptor must never imply support that the
instruction profile does not provide.

### Scalar typing metadata

Every call instruction carries the effective source call-site mode explicitly:
`0` weak, `1` strict. The callee module's mode does not override the caller's
mode. A module descriptor also retains its source-unit mode. This profile does
not implement VM-to-native calls; `NATIVE_CALL` remains deferred.

## Bytecode verifier requirements

The verifier must reject:

- unknown or reserved opcode IDs;
- malformed, overlong, truncated, or overflowing operands;
- invalid constant, symbol, local, and function indexes;
- invalid enum/flag values;
- branches outside code or into non-instruction bytes;
- stack underflow and inconsistent statically knowable stack heights;
- code ranges outside the code stream or overlapping function ranges;
- invalid return flags or top-level-only `HALT` in a function;
- reachable fall-through beyond a function's code range;
- instructions emitted for unsupported IR nodes.

Stack-height analysis starts at height zero for each function entry. At control
flow joins, incoming stack heights must match. A terminal `RETURN`, `THROW`, or
`HALT` has no successor. This verifier is structural, not a sandbox.

## Decision status

Accepted. This profile is the executable Phase 2 instruction and verifier
contract. It does not authorize VM execution or SPB serialization.

## Consequences

- The first generator is deliberately narrow; arrays, object execution,
  exceptions, native calls, and closures need later profile amendments.
- Stable IDs and codecs are centralized and versioned.
- Existing IR nodes without code generation are rejected, not omitted.
- Future instructions require a reviewed ADR amendment and tests.

## Security implications

Canonical operands and strict boundary checks reduce ambiguous decoding and
verifier/generator disagreement. Bytecode validity does not make execution a
sandbox.

## Performance implications

Byte-sized opcodes and canonical ULEB128 keep common operands compact. The
verifier performs bounded decoding and control-flow analysis before packaging.

## Compatibility implications

The instruction semantics are engine-independent. Weak/strict call-site mode is
explicit. The codec and verifier must run on PHP 8.0 through 8.5; this ADR does
not make a claim about tested compatibility.
