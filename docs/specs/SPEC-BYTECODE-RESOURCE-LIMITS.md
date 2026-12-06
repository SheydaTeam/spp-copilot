# SPP Bytecode Resource Limits Specification

**Status:** `RECOMMENDED_FOR_APPROVAL` for open limits; no Runtime implementation.
**Format:** SPB 1.0 bytecode profile
**Revision:** 1.0

## 1. Scope and authority

ADR-013 is normative for opcode IDs, operands, stack effects, canonical
ULEB128 encoding, and the rule that HALT is valid only in a Top-Level Unit.
ADR-001 remains normative for the 256 MiB package and 128 MiB section limits.
The approved CODE section maximum in D-05 is exactly 16 MiB.

This document does not approve Runtime execution limits. Execution steps,
call-frame depth, recursion, dynamic allocation, string/array growth, Runtime
memory, and native-call limits remain Phase 4 decisions.

## 2. Approved limits

| Limit | Value | Status |
|---|---:|---|
| Complete CODE section | 16 MiB | `MAINTAINER_APPROVED` |
| Maximum call argc | 256 | `RECOMMENDED_FOR_APPROVAL`; may not exceed parameter count |
| Maximum parameters per Function | 256 | `RECOMMENDED_FOR_APPROVAL` |

The 256-byte-call/parameter limit is a size budget. A package is invalid if
`total_parameter_count > 256` or `argc > min(total_parameter_count, 256)`.

## 3. Static resource limits

The values below are proposals for maintainer approval. They are not accepted
merely because they are specified here.

| Limit | Proposed value | Enforcement point | Worst-case serialized or parser cost |
|---|---:|---|---|
| Unit count | 4,096 | CODE header and Unit table | 131,072 bytes of 32-byte Unit records |
| Function count | 4,096 | FUNC and CODE headers | 163,840 bytes of 40-byte descriptors |
| Unit Local Slots per Unit | 4,096 | CODE Unit record/table parser | 16,384 bytes per table entry area |
| Function Local Slots per Function | 4,096 | FUNC descriptor/table parser | 16,384 bytes per table |
| Aggregate Local Slots | 262,144 | Cross-section parser/verifier | 1,048,576 raw bytes |
| Parameters per Function | 256 | FUNC parameter table | 2,048 bytes of 8-byte parameter records |
| Aggregate parameter records | 65,536 | FUNC parser/verifier | 524,288 raw bytes |
| Constant count | 65,536 | CONS header/parser/verifier | 655,360 bytes minimum for 10-byte headers/records |
| Aggregate constant bytes | 16 MiB | CONS parser | 16 MiB exact section payload budget |
| Maximum individual string constant | 1 MiB | CONS record parser | 1 MiB copied payload |
| Symbol count | 65,536 | SYMB header/parser/verifier | 524,288 bytes plus names |
| Symbol name | 255 bytes | SYMB record parser | 255 bytes per name |
| Aggregate symbol bytes | 8 MiB | SYMB parser/verifier | 8 MiB exact symbol payload |
| Unit code bytes | 1 MiB | CODE Unit range parser | 1 MiB per stream |
| Function code bytes | 1 MiB | CODE Function range parser | 1 MiB per stream |
| Instructions per Unit | 262,144 | Shared verifier | At least one byte per instruction |
| Instructions per Function | 262,144 | Shared verifier | At least one byte per instruction |
| Instructions per package | 1,000,000 | Shared verifier | 1,000,000 decoded instruction structures |
| Branch targets per package | 262,144 | Shared verifier | One aggregate target set |
| Static stack depth | 1,024 values | Shared verifier | 1,024 integer state entries per state |
| Unique verifier states | 1,000,000 | Shared verifier | Sum of package instruction boundaries |
| Worklist insertions | 2,000,000 | Shared verifier | Initial entry plus at most two successors |
| Worklist processing steps | 2,000,000 | Shared verifier | One processing operation per inserted state |

## 4. Memory and aggregate interactions

The proposed limits must be enforced additively and independently:

- The complete CODE section must also satisfy `length <= 16 MiB`.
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
- `argc <= parameterCount <= 256`.

Raw serialized bytes are not PHP runtime memory:

- Unit Slot records require 4 serialized bytes each.
- Function Slot records require 4 serialized bytes each.
- Temporary PHP arrays for symbol and slot lookup can require more memory.
- Future Runtime variable-cell storage is separately bounded and deferred.

## 5. Verifier work model

A verifier state is the pair `(ownerStreamKind, streamOffset, stackHeight)`.
The owner stream is either a Unit or Function stream. A state is not identified
by only an instruction offset because a join at the same offset with a
different stack height is invalid. Repeated visits use the existing state.

For package verification:

- Each Unit and Function stream has an independent offset space.
- Instruction boundaries are registered before control-flow analysis.
- A Unique State is an accepted `(streamIndex, offset, height)` tuple.
- A join that differs from the existing state is a stack-height error.
- Worklist insertion occurs for each newly scheduled successor edge.
- Worklist processing occurs once for each dequeued state.
- Repeated processing of an existing state is not a new Unique State.
- Conditional instructions produce at most two successor edges.
- Terminal instructions produce no successor edge.

The proposed package maximum of 1,000,000 instructions bounds the sum of
instruction boundaries. Therefore the 1,000,000 Unique State limit is based
on one accepted state per boundary. This remains a proposal rather than a
mathematical guarantee about every possible control-flow graph. Since state
height is a scalar and inconsistent joins are rejected, no branch can add more
than one state per reachable boundary.

The worklist insertion bound is 2,000,000: initial state plus at most two
successors per state. The processing bound is 2,000,000. These values require
benchmark evidence on PHP 8.0-8.5 before approval.

## 6. Branch target limit

A package-wide independent `branchTargetCount` is maintained by the verifier.
Every JUMP or JUMP_IF_FALSE operand adds one branch target use. The proposed
maximum is 262,144 package-wide. It is not derived from only one Unit or one
Function maximum.

A target must be an instruction boundary in the same Unit or Function stream.
Cross-stream targets are always rejected.

## 7. Boundary tests

Implementations must test:

- Each maximum and maximum plus one.
- CODE exactly 16 MiB and 16 MiB plus one byte.
- 4,096/4,097 Units.
- 4,096/4,097 Functions.
- 262,144/262,145 instructions in one owner.
- 1,000,000/1,000,001 package instructions.
- 65,536/65,537 constants and symbols.
- 256/257 parameters.
- 1,024/1,025 static stack values.
- 262,144/262,145 branch target uses.
- 1,000,000/1,000,001 unique states.
- Worklist insertion and processing limits.
- Aggregate Local Slot, parameter, symbol, and constant overflow.

## 8. Benchmark requirements

Before promotion to normative status, benchmark:

- 1,000,000 linear instructions.
- 262,144 branches per package.
- 1,000,000 unique states.
- 2,000,000 worklist insertions and processing steps.
- Worst-case 4,096 Units and 4,096 Functions.
- Worst-case 262,144 aggregate Local Slots.

Record PHP 8.0-8.5 64-bit results, peak memory, elapsed time, and package
validation work. No Runtime benchmark is claimed.
