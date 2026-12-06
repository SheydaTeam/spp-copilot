# Proposal: R-08 Bytecode Resource Limits and Top-Level Unit Contract

**Status:** Historical proposal. The canonical normative document is
`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md`. Open numeric values in that
document are not approved unless explicitly marked.

**Status:** `RECOMMENDED_FOR_APPROVAL`; not approved and not normative

**Scope:** R-08 static bytecode limits and shared Decoder/Verifier guarantees.
This document does not implement a limit, serializer, VM, or Runtime.

## Revision history

| Revision | Date | Status | Change |
|---|---|---|---|
| 1.0 | 2026-12-05 | Draft | Initial static-limit and Top-Level Unit proposal |
| 1.1 | 2026-12-05 | Draft | Added Unit/Function slots and Include/Require gap |
| 1.2 | 2026-12-06 | Recommended for approval | Incorporated approved multi-Unit, scope, optional-parameter, and 16 MiB CODE decisions; added complete static-limit recommendations |


## 1. Authoritative boundaries

ADR-013 defines opcode identifiers, operands, stack effects, canonical ULEB32,
and the rule that `HALT` is valid only in a Top-Level Unit. It does not define
serialized CODE, static resource limits, or a Unit model.

The following decisions are `MAINTAINER_APPROVED` and are not reopened:

1. A source PHP file is one Top-Level Unit; multiple Units may exist in one package.
2. Unit and Function Local Slots are compile-time indexes bound to variable
   cells in an active Runtime Scope.
3. Optional parameters are trailing constant defaults. Call arity is
   `minimum_required_arity <= argc <= total_parameter_count`.
4. `CONS`, `SYMB`, `FUNC`, and `CODE` are designed and validated together.
5. The complete serialized `CODE` section is at most 16 MiB.

## 2. Existing accepted limits

| Limit | Value | Authority |
|---|---:|---|
| Package size | 256 MiB | ADR-001 |
| Individual section size | 128 MiB | ADR-001 |
| Section count | 5-32 | ADR-001 |
| Directory size | 1 KiB | ADR-001 |
| Header size | 64 bytes | ADR-001 |
| Directory entry size | 32 bytes | ADR-001 |
| META size | 4,096 bytes | ADR-014 |
| CBM size | 65,536 bytes | ADR-014 |
| SIGN envelope | 82 bytes | ADR-002 |
| Canonical ULEB32 | five bytes maximum; maximum `0xffffffff` | ADR-013 |
| CODE section | 16 MiB total | Maintainer-approved D-05 |

No accepted numeric limits currently exist for Unit, Function, instruction,
constant, symbol, local-slot, stack-depth, call-argc, branch-target, or
verifier-work quantities.

## 3. Enforcement layers

### Container

The SPB parser proves package and section bounds before payload allocation.
The 16 MiB CODE maximum is a payload-specific lower bound: a package may
contain a 128 MiB individual section only when that section is not `CODE`.

### Shared static verifier

`InstructionDecoder`, `OpcodeRegistry`, `OpcodeDefinition`, and
`BytecodeVerifier` enforce binary operands, cross-section references,
instruction boundaries, control flow, static stack height, and work bounds.
They are the same source rules used for compiler bytecode and serialized CODE.

### Future Runtime

Execution-step, call-frame, recursion, dynamic allocation, string, array,
memory, and native-call limits are separate Phase 4 concerns. Static instruction
and verification limits do not bound loop execution or sandbox native PHP.

## 4. Recommended static limits

All values in this table are `RECOMMENDED_FOR_APPROVAL`. They are sizing
budgets, not evidence of acceptance.

| Limit | Recommended value | Enforcement layer | Budget rationale |
|---|---:|---|---|
| CODE section length | 16 MiB | CODE parser/container cross-check | Approved D-05 |
| Unit count | 4,096 | CODE header/parser; package verifier | 48-byte Unit record maximum ~196 KiB |
| Function count | 4,096 | FUNC/CODE parser and verifier | 40-byte descriptor maximum ~164 KiB |
| Unit Local Slots per Unit | 4,096 | CODE Unit record/table parser | At 8 bytes/table entry ~32 KiB |
| Function Local Slots per Function | 4,096 | FUNC descriptor/table parser | At 4 bytes/table entry ~16 KiB |
| Aggregate Local Slots | 262,144 | Shared verifier | ~1 MiB maximum slot storage |
| Parameters per Function | 256 | FUNC descriptor | 8-byte parameter record; 1,024-byte table |
| Aggregate parameter descriptors | 65,536 | FUNC parser/verifier | 512 KiB parameter table |
| Constant count | 65,536 | CONS parser/verifier | 65,536 valid u32 indexes |
| Aggregate constant bytes | 16 MiB | CONS parser/verifier | At most the CODE-side aggregate; payload excluded by exact records |
| Individual string constant | 1 MiB | CONS parser | Bounded payload copy |
| Symbol count | 65,536 | SYMB parser/verifier | 16-bit category plus u32 index budget |
| Maximum symbol name | 255 bytes | SYMB parser | Includes leading `$` for variable identities |
| Aggregate symbol bytes | 8 MiB | SYMB parser/verifier | Prevents many large names |
| Unit code-stream bytes | 1 MiB | CODE range/parser | Bounded per-Unit instruction decode |
| Function code-stream bytes | 1 MiB | CODE range/parser | Bounded per-Function instruction decode |
| Instructions per Unit | 262,144 | Shared verifier | Must fit in 1 MiB stream |
| Instructions per Function | 262,144 | Shared verifier | Must fit in 1 MiB stream |
| Instructions per package | 1,000,000 | Shared verifier | 16 MiB worst-case is more restrictive in bytes |
| Branch targets per package | 262,144 | Shared verifier | Larger targets cannot exist with 262,144 per stream class |
| Static operand-stack depth | 1,024 values | Shared verifier | Small fixed work bound per reachable state |
| Function call argument count | 1,024 | Shared verifier | Must also satisfy descriptor minimum/maximum |
| Unique verifier states | 4,194,304 | Shared verifier | Upper bound on `(unit/function offset, height)` states |
| Worklist insertions | 8,388,608 | Shared verifier | Two successors per state is still bounded |
| Worklist processing steps | 8,388,608 | Shared verifier | Same bound as insertion plus one initialization |

Aggregate interaction rules:

- `Unit count * 48` and `Function count * 32` must remain inside 16 MiB.
- `instructionsPerUnit` and `instructionsPerFunction` each have the 262,144
  bound; the package total is additionally 1,000,000.
- `instructionCountPerPackage <= CODELengthBytes` is a lower-bound sanity
  check, not an arithmetic estimate: a valid instruction requires at least one
  opcode byte.
- `aggregateLocalSlots <= 262144`.
- `aggregateParameterDescriptors <= 65536`.
- `unitLocalSlots + functionLocalSlots` is part of aggregate Local Slots.
- `symbolCount <= 65536` and `constantCount <= 65536`.
- Static limits are checked before allocating derived decoder/verifier maps.

Boundary tests must cover every maximum and maximum plus one. No benchmark
exists for these values; benchmark evidence should measure worst-case linear
decoding and control-flow join time on the target PHP 8.0 through 8.5 matrix
before any value is promoted from proposal to accepted limit.

## 5. Top-Level Unit terminal policy

`RECOMMENDED_FOR_APPROVAL`:

- A package may contain one or more Units.
- Every Unit is a single source PHP file.
- A Unit may be empty.
- Falling through the end of a non-empty or empty Unit is valid.
- `HALT` is permitted, but not mandatory, only as a terminal Unit instruction.
- `RETURN` is rejected in a Top-Level Unit in Profile 1.0.
- A Unit may call a statically resolved `FUNCTION_CALL`.
- `METHOD_CALL` is rejected in Profile 1.0.
- Instructions after `HALT`, `RETURN`, or `THROW` are unreachable and rejected.
- Branches are limited to instruction boundaries in the same Unit stream.
- The top-level operand stack starts at height zero.

Rationale: this preserves ADR-013's terminal `HALT` rule, adds no new opcode,
and avoids assigning PHP `return` semantics to top-level files.

## 6. Entry-point recommendation

`RECOMMENDED_FOR_APPROVAL`:

- Unit identity is independent of package entry status.
- Unit ID is a unique `u32` assigned deterministically in package canonical
  Unit order.
- A 16-byte source identity identifies the source-file identity and is distinct
  from a PHP symbol identity.
- The CODE Unit record carries an entry flag. At least one Unit must set it.
- Package Unit inventory and designated entry Units are represented separately
  from direct/include execution:
  - Unit inventory: every Unit record.
  - Entry designation: entry flag.
  - Direct Unit execution: entry Unit plus the caller's active Global Scope.
  - Include/Require execution: not implemented in Profile 1.0.
  - Initialization: no package initialization state in Profile 1.0.
- Unit order is canonical serialization order, not runtime execution order.
- Unit ID order must not imply fall-through or package initialization order.

WordPress loading selects designated entry Units by package loader policy;
helper/source Units remain inventory entries. A package is not required to
contain exactly one entry Unit. Multiple entry Units are permitted, but
runtime selection between entries requires an approved loader contract outside
the bytecode format.

## 7. PHP variable Scope contract

The following are `MAINTAINER_APPROVED` architecture:

- Local Slots are compile-time owner-local indexes.
- Runtime values belong to active Scope/Environment variable cells.
- A Unit Slot binds against the active Global or inherited Scope.
- A Function Slot binds into a Function activation Scope.
- Two Units in the same active Scope resolve the same variable name to the same
  variable cell.
- Separate requests isolate mutable variable state.

Profile classification:

| Feature | Profile 1.0 classification | Boundary |
|---|---|---|
| Top-Level variables | Supported | Unit Slot references canonical variable symbol |
| Function-local variables | Supported | Function Slot references canonical variable symbol |
| `global` | Rejected by Compiler | No approved `global` opcode/descriptor |
| `$GLOBALS` | Rejected by Compiler | No canonical variable semantics |
| Superglobals | Rejected by Compiler | No approved binding contract |
| `static` local variables | Rejected by Compiler | Function activation scope only |
| Dynamic variable names | Rejected by Compiler | Variable symbols must be canonical |
| `get_defined_vars()` | Rejected by Compiler | No scope-introspection opcode |
| `extract()` | Rejected by Compiler | No dynamic Scope mutation |
| `compact()` | Rejected by Compiler | No dynamic Scope construction |
| Include/Require | Rejected by Compiler | No Profile 1.0 include contract |

The exact variable identity is the canonical PHP variable name, including the
leading `$`. A Unit or Function Slot table maps its ordinal index to one
`SYMB` variable record. The Runtime or future execution context is responsible
for binding that symbol to a mutable cell; no duplicate value storage is
permitted per Unit or Slot.

## 8. Include/Require policy

`NOT_SUPPORTED_IN_PROFILE_1_0`.

Existing evidence:

- ADR-013 has no include opcode.
- `CompatibilityAnalyzer` rejects AST `Include_` as `php.eval`.
- `AstToIrTransformer` has no include lowering.
- No Unit resolution or package identity mechanism is approved.

Profile 1.0 therefore rejects static and dynamic include/require, include_once,
require_once, once state, circular inclusion, return values from included
files, and missing/circular Unit behavior. These are future-profile semantics
and require a separate ADR/opcode proposal.

## 9. Optional parameters and call arity

The function descriptor contract is:

- `requiredCount` is the number of parameters without default constants.
- `parameterCount` is the total descriptor parameter count.
- Required parameters precede optional parameters.
- Optional parameters reference canonical `CONS` indexes.
- Variadic, reference, named, and unpacked arguments are unsupported.
- Default values must be scalar/null constant `CONS` entries.
- Runtime arguments are positional.
- Calls must satisfy
  `minimumRequiredArity <= argc <= parameterCount`.
- Omitted optional arguments receive the declared default by descriptor index.
- If arity is outside the range, the verifier or Runtime rejects it before
  argument consumption.
- Parameter type metadata may be preserved as future metadata but is not
  executable in Profile 1.0.

This rule is identical for Compiler lowering, `FUNC` serialization, and
`BytecodeVerifier`.

## 10. METHOD_CALL

`NOT_SUPPORTED_IN_PROFILE_1_0`.

`METHOD_CALL` remains in ADR-013 as an operand contract but no executable
method descriptor, receiver binding, method code-stream association, or
METHOD_CALL semantics are approved. Serialized METHOD_CALL and CLAS methods
must be rejected. No candidate opcode ID or descriptor semantics is made
normative here.

## 11. Static/control-flow verification

The shared verifier must:

1. Decode the complete stream without copying beyond the 16 MiB CODE bound.
2. Require canonical ULEB128 and exact `u8` values.
3. Register every instruction boundary before branch resolution.
4. Reject unknown opcodes, truncation, trailing bytes, and noncanonical operands.
5. Reject branch targets outside the owner stream or in an operand byte.
6. Start at stack height zero.
7. Apply the approved stack input/output for every instruction.
8. Reject stack underflow or height above 1,024.
9. Reject inconsistent join heights.
10. Reject unreachable instructions and terminal instructions with successors.
11. Count instructions and branch targets independently.
12. Track unique `(stream, offset, height)` states and worklist operations.
13. Stop at a bound with a deterministic resource diagnostic.
14. Resolve all constant, symbol, Unit, Function, and Local Slot references
   with two-pass bounded parsing.

Verifier work limits are separated:

- Unique states: 4,194,304.
- Worklist insertions: 8,388,608.
- Worklist processing steps: 8,388,608.
- Repeated visits are not counted as unique states but do count as work.

## 12. Unsupported sections

In Profile 1.0:

| Section | Classification | Required behavior |
|---|---|---|
| `CONS` | Supported | Exact section format in the companion proposal |
| `SYMB` | Supported | Exact section format in the companion proposal |
| `FUNC` | Supported when functions exist | Exact section format in the companion proposal |
| `CODE` | Supported | Exact section format in the companion proposal |
| `CLAS` | Rejected | No executable classes |
| `EXCP` | Rejected | No exception regions |
| `IMPT` | Rejected | No native imports |
| `SMAP` | Deferred | May be absent; if present, semantic format remains unapproved |

The container may structurally expose raw optional sections, but Profile 1.0
semantic validation rejects unsupported recognized section types rather than
silently executing or interpreting them.

## 13. Required resource tests

- Every maximum and maximum plus one.
- CODE exactly 16 MiB and 16 MiB plus one.
- 4,096 Unit boundary and 4,097 Unit rejection.
- 4,096 Function boundary and 4,097 rejection.
- 262,144 instructions per Unit and per Function boundaries.
- 1,000,000 instruction package boundary and overflow.
- 65,536 constants/symbols and overflow.
- 4,096 local slots per owner and 262,144 aggregate boundary.
- 256 parameters per Function and 65,536 aggregate parameters.
- Static stack height 1,024 and overflow.
- argc 1,024 and descriptor arity mismatch.
- Verifier state, insertion, and processing bound overflow.
- Worklist repeated visits distinguished from unique states.
