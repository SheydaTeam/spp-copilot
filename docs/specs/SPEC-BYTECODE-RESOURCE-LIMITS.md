# SPP Bytecode Resource Limits Specification

**Status:** `RECOMMENDED_FOR_APPROVAL` for open limits; no Runtime implementation
**Format:** SPB 1.0 bytecode profile
**Revision:** 1.1

## 1. Scope and authority

ADR-013 remains normative for opcode IDs, operands, stack effects, canonical
ULEB128 encoding, and the rule that HALT is valid only in a Top-Level Unit.
ADR-001 remains normative for the 256 MiB package and 128 MiB
individual-section limits. The approved complete CODE section maximum is
exactly 16 MiB (`MAINTAINER_APPROVED`, D-05).

This document does not approve Runtime execution limits. Execution steps,
call-frame depth, recursion, dynamic allocation, string/array growth, Runtime
memory, and native-call limits remain deferred.

## 2. Approved limits

| Limit | Value | Status |
|---|---:|---|
| Complete CODE section | 16 MiB | `MAINTAINER_APPROVED` |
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
| Branch targets per package | 262,144 | Shared verifier | One package-wide target-use set |
| Static operand-stack depth | 1,024 values | Shared verifier | A single fixed-height integer per accepted state |
| Unique accepted verifier states | 1,000,000 | Shared verifier | Package-wide accepted state map; proposed, benchmark unresolved |
| Worklist insertions | 1 successor edge budget derived from the state bound | Shared verifier | State or successor-edge semantics explicitly defined below |
| Worklist processing steps | Unique-state budget or 1,000,000 while proposed | Shared verifier | Exactly one accepted state per processing step |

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

- **State map:** accepted `(ownerKind, ownerIndex, streamOffset, stackHeight)`
  tuples. The state map stores one entry for each accepted state.
- **Worklist:** dequeued-pending accepted states only. A duplicate state is
  never inserted while it remains or has already been accepted. It is bounded
  by accepted states plus the initial state, not by every branch attempt.
- **Instruction-boundary map:** one set or sorted map per owner stream. It
  records decoded opcode and operand boundaries and is not the state map.
- **Stack-height tracking:** scalar integer height carried with each accepted
  state. A depth of 1,024 means each state carries one height integer; it does
  not mean 1,024 integer entries per state.
- **Branch-target tracking:** one package-wide count of JUMP/JUMP_IF_FALSE
  operands, separate from instruction count and unique-state count.

Raw byte storage, decoded instruction objects, state-map entries, worklist
entries, boundary maps, and temporary parser allocations are separate
accounting categories. Serialized bytes are not PHP Runtime memory.

## 6. Worklist accounting

A verifier state has identity
`(ownerStreamKind, ownerIndex, streamOffset, stackHeight)`.
The owner stream kind is Unit or Function; ownerIndex is the Unit ID or
contiguous Function stream index.

The procedure is:

1. Decode and register every instruction boundary for every stream.
2. Create the initial state for every valid entry root at stream offset zero
   and height zero.
3. On scheduling a successor:
   - if no state with that tuple exists and the height does not conflict with
     an already accepted state at that boundary, accept and insert the state;
   - if the exact tuple exists, perform no insertion and do not reprocess it;
   - if a different height exists at the same owner and offset, reject the
     join as an inconsistent stack height.
4. Dequeue and process each accepted state exactly once.
5. Terminal instructions add no successor. Conditional instructions add at
   most two successor edges. Nonterminal unconditional instructions add at
   most one.

“Worklist insertion” counts successor-edge insertions of accepted states. It
does not count initial root creation or duplicate/conflicting successor
attempts. “Worklist processing” counts dequeued accepted states. With package
instruction-boundary count `I`, at most `I` accepted states can exist because
one tuple has at most one accepted height per owner stream offset, and at most
`2I` successor edges can point to accepted states. Including initial roots:

- accepted states: `<= I`
- worklist insertions: `<= 1 + 2I` (counting initial state insertions)
- processing steps: `<= I` accepted states

A fixed worklist insertion and processing limit is **UNRESOLVED** and is not
retained. A defensible alternative is a derived bound of `1 + 2I`, with
`I <= 1,000,000`, while benchmark evidence is missing for a promoted fixed
bound. The proposed 1,000,000 accepted-state bound must not be confused with
the successor-edge bound.

## 7. Branch-target limit

A package-wide independent `branchTargetCount` is maintained by the verifier.
Every JUMP or JUMP_IF_FALSE operand is one branch-target use. The proposed
maximum is 262,144. It is not derived from only one stream maximum.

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
- 262,144/262,145 branch target uses.
- 1,000,000/1,000,001 unique accepted states.
- Derived worklist insertion and processing overflow.
- Aggregate Local Slot, parameter, symbol, and constant overflow.

## 10. Benchmark requirements

Before promotion to normative status, benchmark:

- 1,000,000 linear instructions.
- 262,144 branches per package.
- 1,000,000 unique accepted states.
- Worklist insertion and processing workloads derived from `I`.
- Worst-case 4,096 Units and 4,096 Functions.
- Worst-case 262,144 aggregate Local Slots.

Record PHP 8.0-8.5 64-bit results, peak memory, elapsed time, and validation
work. No Runtime benchmark is claimed.
