# SPP Bytecode Resource Limits Specification

**Status:** `RECOMMENDED_FOR_APPROVAL` for open limits; no Runtime implementation
**Format:** SPB 1.0 bytecode profile
**Revision:** 1.7

## 1. Scope and authority

ADR-013 remains normative for opcode IDs, operands, stack effects, canonical
ULEB128 encoding, and the rule that HALT is valid only in a Top-Level Unit.
ADR-001 remains normative for the 256 MiB package and 128 MiB
individual-section limits. The approved complete CODE section maximum is
exactly 16 MiB (`MAINTAINER_APPROVED`, D-05).

This document does not approve Runtime execution limits. Execution steps,
call-frame depth, recursion, dynamic allocation, string/array growth, Runtime
memory, and native-call limits remain deferred.

## 2. Limit classifications

### Maintainer-approved limits

| Limit | Value | Status |
|---|---:|---|
| Complete CODE section | 16 MiB | `MAINTAINER_APPROVED` |

### Recommended limits

| Limit | Value | Status |
|---|---:|---|
| Maximum parameters per Function | 256 | `RECOMMENDED_FOR_APPROVAL` |
| Maximum Function Call argc | 256 | `RECOMMENDED_FOR_APPROVAL`; also <= descriptor total parameter count |

## 3. Proposed static limits

The values below are proposals only. No proposed value is approved solely
because it appears here.

| Limit | Proposed value | Enforcement point | Serialized or parser cost |
|---|---:|---|---|
| Unit count | 4,096 | CODE header and Unit table | 131,072 bytes of 32-byte Unit records |
| Function count | 4,096 | FUNC and CODE headers | 163,840 bytes of 40-byte descriptors |
| Unit Local Slots per Unit | 4,096 | CODE Unit table parser | 16,384 bytes per Unit table |
| Function Local Slots per Function | 4,096 | FUNC slot table parser | 16,384 bytes per Function table |
| Aggregate Local Slots | 262,144 | Cross-section parser/verifier | 1,048,576 serialized bytes |
| Parameters per Function | 256 | FUNC parameter table | 2,048 bytes of 8-byte parameter records |
| Aggregate parameter records | 65,536 | FUNC parser/verifier | 524,288 serialized bytes |
| Constant count | 65,536 | CONS header/parser/verifier | 524,288-byte minimum record area: 8-byte header per record plus zero payload |
| Aggregate constant payload bytes | 16 MiB | CONS parser/verifier | Payload only, excluding 8-byte record headers and the 32-byte Section header |
| Maximum individual string payload | 1 MiB | CONS record parser | 1 MiB payload |
| Symbol count | 65,536 | SYMB header/parser/verifier | 8 MiB maximum record area under the proposed aggregate limit |
| Maximum symbol name | 255 bytes | SYMB record parser | 255 name bytes |
| Aggregate symbol record-area bytes | 8 MiB | SYMB parser/verifier | Name payload plus 8-byte record headers |
| Unit code bytes | 1 MiB | CODE Unit range parser | 1 MiB per stream |
| Function code bytes | 1 MiB | CODE Function range parser | 1 MiB per stream |
| Instructions per Unit | 262,144 | Shared verifier | At least one byte per instruction |
| Instructions per Function | 262,144 | Shared verifier | At least one byte per instruction |
| Instructions per package | 1,000,000 | Shared verifier | Sum of decoded instruction boundaries |
| Branch target uses per package | 262,144 | Shared verifier | Count every JUMP/JUMP_IF_FALSE operand |
| Static operand-stack depth | 1,024 values | Shared verifier | A single fixed-height integer per accepted state |
| Unique accepted verifier states | Derived: <= I, I <= 1,000,000 | Shared verifier | No independent fixed limit |
| Queue insertion count | `DERIVED_BOUND`: == accepted states | Shared verifier | No fixed limit |
| Successor edge attempt count | `DERIVED_BOUND`: <= 2I | Shared verifier | No fixed limit |
| Processing steps | `DERIVED_BOUND`: successful == accepted states | Shared verifier | Exactly one step per accepted/dequeued state |

## 4. Constant and symbol byte accounting

Every CONS record consists of an 8-byte record header and a payload. There are
no implicit alignment bytes. For the minimum 65,536-record count, the minimum
record area is `65,536 * 8 = 524,288 bytes`; this requires 65,536 null records
with zero-byte payloads. A bool record adds 1 byte, an int64 or float64 record
adds 8 bytes, and a string record adds its exact byte length.

The limits are defined separately:

- `aggregateConstantPayloadBytes` counts only CONS payload bytes.
- `aggregateConstantRecordAreaBytes` counts 8-byte record headers plus payload
  bytes.
- `aggregateConstantSectionBytes` counts the 32-byte CONS header plus the
  complete record area.
- Aggregate constant payload bytes remain a proposed 16 MiB limit; aggregate
  record-area and section sizes must additionally pass the 128 MiB container
  section limit and all exact-length checks.

SYMB similarly separates 8-byte record headers and canonical name payload
bytes. The proposed 8 MiB symbol aggregate applies to the record area: 8 bytes
per record plus exact name bytes. The 32-byte SYMB header is not included in
that aggregate. The complete SYMB section is the 32-byte header plus the exact
record area.

The 128 MiB container section limit and the complete 256 MiB package limit
remain independent upper bounds; they do not replace the smaller recommended
payload or record-area limits.

## 5. Verifier memory model

The verifier shall bound and account for each structure independently:

- **State map:** key `(ownerKind, ownerIndex, streamOffset)` and value
  `stackHeight`. This map stores at most one accepted height per boundary.
- **Worklist:** accepted states that have not yet been processed. An accepted
  state is inserted once and dequeued once.
- **Opcode-start map:** one set or sorted map per owner stream. It records the
  start offset of each decoded opcode, which is an Instruction Boundary.
  Operand byte offsets or spans may be tracked separately for decoding,
  diagnostics, or validation; they are not Instruction Boundaries.
- **Stack-height tracking:** scalar integer height carried with each accepted
  state. A depth of 1,024 means each state carries one height integer; it does
  not mean 1,024 integer entries per state.
- **Branch-target tracking:** one package-wide count of JUMP/JUMP_IF_FALSE
  operands, separate from instruction count and unique-state count.

Raw byte storage, decoded instruction objects, state-map entries, worklist
entries, boundary maps, and temporary parser allocations are separate
accounting categories. Serialized bytes are not PHP Runtime memory.

## 6. Worklist accounting

`instructionBoundaryCount` is the total number of decoded opcode-start offsets
(Instruction Boundaries) in all non-empty Unit and Function streams. It
excludes zero-length Unit streams and operand byte offsets or spans.

An Instruction Boundary is exclusively the start offset of a decoded opcode.
Operand byte offsets and spans may be tracked separately for decoding,
diagnostics, or validation, but they are never Instruction Boundaries. The
exclusive stream end offset is `streamCodeOffset + streamCodeLength`; it is a
stream cursor, not an Instruction Boundary. A branch target must resolve to an
actual opcode-start offset in the same owner stream, never an operand offset or
the exclusive stream end.

The actual State Map key is
`(ownerStreamKind, ownerIndex, streamOffset)`. Its value is exactly one
accepted `stackHeight`. The conceptually accepted state is that key plus its
accepted value. It is not a multi-height map entry.

- `acceptedStateCount`: accepted unique State Map keys.
- `queueInsertionCount`: accepted states inserted into the worklist. Every
  verifier root is included. A second visit with the same height is a duplicate
  and is neither reinserted nor reprocessed. A second visit with a different
  height rejects the stream.
- `successorEdgeAttemptCount`: every successor edge produced or attempted from
  a processed instruction, including an edge to an already accepted state.
- `processingStepCount`: accepted states dequeued and processed exactly once.

The relationships are:

- `acceptedStateCount <= instructionBoundaryCount`.
- `queueInsertionCount == acceptedStateCount` for every complete
  worklist insertion phase.
- On successful verification,
  `processingStepCount == acceptedStateCount`.
- On an early failed verification, `processingStepCount < acceptedStateCount`
  may hold.
- `successorEdgeAttemptCount <= maximumSuccessorsPerInstruction *
  instructionBoundaryCount`.

Actual successor maxima follow the complete ADR-013 Profile 1.0 opcode table:

Source locators in `docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md`:

- "Instruction encoding and offsets", lines 34-43.
- "Profile 1.0 opcode table", lines 48-74.
- "The verifier must reject", lines 118-129.
- "Stack-height analysis", lines 131-133.

| Opcodes | Terminal | Branch | Fallthrough | Maximum successors |
|---|---|---|---|---:|
| NOP | No | No | Existing next boundary | 1 |
| CONST | No | No | Existing next boundary | 1 |
| LOCAL_GET | No | No | Existing next boundary | 1 |
| LOCAL_SET | No | No | Existing next boundary | 1 |
| DUP | No | No | Existing next boundary | 1 |
| POP | No | No | Existing next boundary | 1 |
| ADD, SUB, MUL, DIV, CONCAT | No | No | Existing next boundary | 1 |
| EQ, IDENTICAL, LT | No | No | Existing next boundary | 1 |
| JUMP | No | Target only | No | 1 |
| JUMP_IF_FALSE | No | Target plus existing next boundary | Conditional | 2 |
| FUNCTION_CALL | No | No | Existing next boundary | 1 |
| METHOD_CALL | No; unsupported/rejected | Rejected before CFG verification | Rejected before CFG verification | 0 accepted executable successors |
| RETURN | Yes | No | No | 0 |
| THROW | Yes | No | No | 0 |
| HALT | Yes | No | No | 0 |

Unsupported instructions do not enter the accepted executable control-flow
graph. Therefore `maximumSuccessorsPerInstruction = 2` for the complete
approved executable ADR-013 opcode profile. This produces
`successorEdgeAttemptCount <= 2 * instructionBoundaryCount`.

### Verifier roots

Static verification roots are independent of Runtime Entry Selection:

- Every non-empty Unit stream is a separate verification root at stream offset
  zero. The proposed initial root stack height is zero.
- Every Function stream is a separate verification root at stream offset zero
  with stack height zero, as established by ADR-013.
- Every zero-length Unit stream contributes no verifier root and no accepted
  state.
- The zero-length Unit stream is structurally valid only as an empty or
  declaration-only Unit; no state is scheduled outside the boundary map.

The Unit initial stack-height rule is a recommendation because ADR-013 does
not explicitly state a Top-Level Unit root height. If it is not approved, that
item remains unresolved and the Unit-root rule must not be promoted to
normative status.

Unreachable detection is stream-local: after independently processing every
non-empty Unit and Function root, every instruction boundary in that stream
must be reachable from that owner's root. Runtime entry eligibility does not
reduce this coverage.

### Unit and Function stream ends

- A nonterminal instruction that has a following instruction boundary
  produces a normal fallthrough successor to that boundary.
- Reaching the offset exactly at the end of a non-empty Unit stream is
  end-of-Unit behavior. This is unresolved: it is not classified as valid,
  invalid, normal termination, or implicit HALT until a maintainer decision.
- A branch operand that leaves the owner stream is always invalid; it is
  distinct from reaching the final offset of a Unit by ordinary fallthrough.
  A branch operand may not target the final stream offset merely because that
  offset equals the end of the stream; it must identify an instruction
  boundary.
- A terminal opcode has no successor. `HALT` is Unit-only. `THROW` and
  `RETURN` ownership are covered in the R-09 terminal-ownership rule.
- A zero-length Unit has no instruction boundary or state and no fallthrough
  successor.

For Function streams, ADR-013's verifier rule is exact:
"reachable fall-through beyond a function's code range" is rejected
(ADR-013, "The verifier must reject"). The ADR-013 verifier section also
states that a terminal `RETURN`, `THROW`, or `HALT` has no successor. A
Function reaching end-of-range without a terminal successor is therefore
invalid; this specification does not extend Unit fallthrough semantics to
Functions.

A fixed 1,000,000 accepted-state limit is redundant while the package
Instruction limit is also 1,000,000: `acceptedStateCount <=
instructionBoundaryCount <= 1,000,000`. It is therefore not retained as an
independent fixed limit. A separate lower accepted-state limit would require
both a distinct memory constraint and benchmark evidence. Fixed Queue
Insertion and Processing limits are not retained; successful verification
uses exact equality with accepted-state count.

## 7. Branch-target limit

A package-wide independent `branchTargetUseCount` is maintained by the verifier.
Every JUMP or JUMP_IF_FALSE operand is counted exactly once, including
multiple operands that point to the same instruction boundary. This counter
is not a deduplicated set. A separate deduplicated set may exist for storage
or analysis only if its purpose is stated independently.
The proposed maximum is 262,144 and remains
`RECOMMENDED_FOR_APPROVAL`, not maintainer-approved.

A target must be an instruction boundary in the same Unit or Function stream.
Cross-stream targets are rejected.

## 8. Aggregate interactions

The proposed limits must be enforced independently and additively:

- Complete CODE section: `length <= 16 MiB`.
- `unitCount <= 4096`.
- `functionCount <= 4096`.
- `aggregateLocalSlots <= 262144`.
- `aggregateParameterRecords <= 65536`.
- `constantCount <= 65536`.
- `symbolCount <= 65536`.
- `instructionCountPerUnit <= 262144`.
- `instructionCountPerFunction <= 262144`.
- `instructionCountPerPackage <= 1000000`.
- `unitCodeBytes <= 1MiB` and `functionCodeBytes <= 1MiB`.
- `argc <= parameterCount <= 256`, once the proposed parameter limit is
  approved.

## 9. Boundary tests

Implementations must test each maximum and maximum plus one:

- CODE exactly 16 MiB and 16 MiB plus one byte.
- 4,096/4,097 Units and Functions.
- 262,144/262,145 instructions in one owner.
- 1,000,000/1,000,001 package instructions.
- 65,536/65,537 constants and symbols.
- 256/257 parameters.
- 1,024/1,025 static stack heights.
- 262,144/262,145 `branchTargetUseCount` values.
- Exactly 1,000,000 package instruction boundaries.
- 1,000,001 package instruction boundaries.
- Multiple control-flow paths converging on the same boundary with the same
  height.
- Multiple control-flow paths converging on the same boundary with different
  heights.
- Successful verification where `queueInsertionCount == acceptedStateCount`.
- Successful verification where
  `processingStepCount == acceptedStateCount`.
- Aggregate Local Slot, parameter, symbol, and constant overflow.

## 10. Benchmark requirements

Before promotion to normative status, benchmark:

- 1,000,000 linear instructions.
- 262,144 branches per package.
- 1,000,000 package Instruction boundaries and derived accepted-state coverage.
- Worklist insertion and processing workloads derived from `I`.
- Worst-case 4,096 Units and 4,096 Functions.
- Worst-case 262,144 aggregate Local Slots.

Record PHP 8.0-8.5 64-bit results, peak memory, elapsed time, and validation
work. No Runtime benchmark is claimed.
