# Proposal: R-08 Bytecode Resource Limits and Top-Level Unit Contract

**Status:** Proposal for maintainer review; not approved and not normative

**Scope:** R-08 static bytecode limits, shared Decoder/Verifier guarantees, and
Top-Level Unit representation. This document does not implement a limit,
serializer, VM, or Runtime.

## Revision history

| Revision | Status | Change |
|---|---|---|
| 1.0 | Draft | Initial static-limit and Top-Level Unit proposal. |
| 1.1 | Draft | Added approved Unit/Function Local Slot ownership, canonical SYMB variable identity, Runtime Scope/Environment separation, and Include/Require gap classification. |

## 1. Executive summary

The repository has accepted opcode IDs and operand rules in
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md`, but it has no accepted
serialized CODE format or serialized Top-Level Unit record. It also has no
approved static limits for instruction count, function count, constant count,
symbol count, local count, static stack depth, call argument count, or verifier
work.

The existing container limits are enforced by
`packages/compiler/src/Spp/Package/SpbContainer.php` and by the R-02 revision
of that implementation. Runtime execution limits are not defined here.

## 2. Existing limits inventory

| Limit | Value/unit | Authority | Enforced | Evidence |
|---|---:|---|---|---|
| SPB package size | 268,435,456 bytes / 256 MiB | ADR-001; `SPEC-SPB-CONTAINER.md` 9.1 | Container parser and Builder | `SpbContainer.php:25,63,302`; `SpbBuilder.php:91` |
| Individual section size | 134,217,728 bytes / 128 MiB | ADR-001; container spec 9.1 | Container parser and Builder | `SpbContainer.php:109`; `SpbBuilder.php:29` |
| Section count | 5-32 entries | ADR-001; container spec 1.1 | Container parser and Builder | `SpbContainer.php:82`; `SpbBuilder.php:49` |
| Directory size | 1,024 bytes | ADR-001; container spec 9.1 | Container parser | `SpbContainer.php:63` |
| Header size | 64 bytes | ADR-001 | Container parser/serializer | `SpbContainer.php:38,216` |
| Directory entry size | 32 bytes | ADR-001 | Container parser/serializer | `SpbContainer.php:98,216` |
| META size | 4,096 bytes including header | ADR-014 | `SpbMeta.php` | `SpbMeta.php:24-25` |
| CBM size | 65,536 bytes | ADR-014 | `CompilerBuildManifest.php` | `CompilerBuildManifest.php:11` |
| CBM dependency-lock inventory | 1-16 entries | ADR-014 | Complete R-04 implementation partially validates | `CompilerBuildManifest.php:99` |
| CBM build-config inventory | 1-64 entries | ADR-014 | Complete R-04 implementation partially validates | `CompilerBuildManifest.php:99` |
| CBM toolchain inventory | 1-32 entries | ADR-014 | Complete R-04 implementation partially validates | `CompilerBuildManifest.php:144` |
| SIGN envelope | Exactly 82 bytes | ADR-002 | Container, SIGN codec, Builder | `SpbContainer.php:192`; `SignEnvelope.php:7` |
| Canonical transcript | Maximum 2,123 bytes | ADR-002 | Construction code, but no package end-to-end verifier yet | ADR-002 exact-signature-input section |
| ULEB32 operand | Up to five bytes; maximum `0xffffffff` | ADR-013 and operand encoding spec | `OperandCodec` | `OperandCodec.php:7-55` |
| Constant pool entries | No numeric limit | No accepted ADR limit | Existing in-memory `ConstantPool` has no bound | `ConstantPool.php` |
| Symbol pool entries | No numeric limit | No accepted ADR limit | Existing in-memory `SymbolPool` has no bound | `SymbolPool.php` |
| Function count | No numeric limit | No accepted ADR limit | Bytecode verifier checks descriptors but has no count bound | `BytecodeVerifier.php` |
| Local count | No numeric limit | No accepted ADR limit | Verifier requires `localCount >= parameter count`; no upper bound | `BytecodeVerifier.php:136` |
| Instruction count | No numeric limit | No accepted ADR limit | No count bound; unreachable analysis is bounded by input | `BytecodeVerifier.php:163-220` |
| CODE size | No numeric limit | ADR-001 section limit is the only known upper bound; no serialized CODE format exists | Container section parser can bound the 128 MiB section | `SpbContainer.php:109` |
| Static stack depth | No numeric limit | Stack-height joins are specified, but maximum height is not specified | Verifier detects underflow and joins; no maximum | `BytecodeVerifier.php:181-220` |
| Call argument count | No numeric limit | ADR-013 records `argc`; fixed/optional semantics are partly specified | Existing R-04 remediation validates against parameters in some paths | `BytecodeVerifier.php:245-290` |
| Runtime execution steps | No numeric limit | Phase 4 only | Not implemented | `PHASE-4-VIRTUAL-MACHINE.md` resource limits |
| Call-frame and recursion depth | No numeric limits | Phase 4 only | Not implemented | `PHASE-4-VIRTUAL-MACHINE.md` section 6 |
| Runtime allocation/strings/arrays | No numeric limits | Phase 4 only | Not implemented | `PHASE-4-VIRTUAL-MACHINE.md` section 6 |

## 3. Enforcement-layer classification

### A. Container limits

Container parser limits enforce package, section, count, header, directory,
padding, and SIGN placement. These are accepted SPB 1.0 limits and must remain
unchanged.

### B. Static bytecode-verification limits

Recommended static limits must be enforced by the shared
`InstructionDecoder`/`BytecodeVerifier` before package bytecode is exposed for
execution. They include CODE byte length, instruction count, operand/index
width, pool indexes, function/unit counts, locals, static stack depth, call
arity, branch complexity, and verification work.

### C. Future Runtime limits

The future Runtime must separately enforce execution steps, call-frame depth,
recursion depth, Runtime-managed allocations, created string/array sizes, and
execution memory. A static instruction count is not an execution-step limit:
a single instruction can occur repeatedly through loops.

No static or Runtime limit claims sandbox native PHP functions or the entire
WordPress process.

## 4. Recommended numeric static limits

The following values are proposed defaults for maintainer review. They are not
accepted merely because they fit existing maxima. Two categories are marked:

- **Recommended:** a concrete default proposed for approval.
- **REQUIRES_MAINTAINER_DECISION:** no current architecture evidence justifies
  a value.

| Limit | Proposed value | Enforcement point | Unit/relationship | Evidence/burden | Status |
|---|---:|---|---|---|---|
| CODE section length | 16 MiB | Container allows 128 MiB; CODE verifier applies lower static bound | Bytes | Leaves package/other sections bounded; worst copy plus decoder memory is bounded | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Function code length | 1 MiB | Shared verifier | Bytes per function | Bounds per-stream branch/stack analysis | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Instruction count | 1,000,000 | Shared verifier | Instructions per package | Worst 1 million instruction visits plus stack-state analysis | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Instruction count per function | 262,144 | Shared verifier | Instructions per function | Avoids a single unbounded control-flow graph | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Constant count | 65,536 | CONS payload/verifier | Entries | At 64 KiB indexes and pool validation; worst payload remains within CODE/package maxima | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Symbol count | 65,536 | SYMB payload/verifier | Entries | Matches 32-bit ULEB index range but does not derive a separate accepted maximum | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Function count | 4,096 | FUNC descriptor/verifier | Function descriptors | Calls, symbols, and function-index work remain bounded | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Top-Level Unit count | 1 | Proposed serialized CODE format/verifier | Units | ADR-013 says top-level unit but not unit count; this MVP proposal avoids an unspecified multi-unit format | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Local variable count | 4,096 | Bytecode verifier | Locals per function | Existing descriptor and local-index work remain bounded by this count | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Unit Local Slot count | 4,096 | Shared decoder/verifier | Unit-local slots per Top-Level Unit | Unit and variable descriptor counts are bounded independently from Runtime bindings | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Function Local Slot count | 4,096 | Shared decoder/verifier | Slots per Function | Function activation frames own slot tables, not Runtime variable scopes | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Static operand-stack depth | 1,024 values | Bytecode verifier | Values per function | Prevents unbounded work per stack join; independent of Runtime heap | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Call argument count | 1,024 arguments | Verifier/call instruction | Arguments per call | Optional parameters, if present, may require between min and max descriptor arity | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Branch target count | 262,144 | Verifier | Target-bearing instructions per package | Bound follows instruction/function maxima | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| Verifier visited-state limit | 4,194,304 | Shared verifier | (offset,height) states | Prevents excessive control-flow join work; value is proposed | `RECOMMENDED; REQUIRES_MAINTAINER_DECISION` |
| CODE serialization table size | 16 MiB proposed; package section max still 128 MiB | CODE parser | Bytes | Header/table and code bytes must fit both limits | `RECOMMENDS LIMIT BELOW EXISTING SECTION MAX; REQUIRES_MAINTAINER_DECISION` |

The 16 MiB CODE recommendation is a compatibility and memory budget choice,
not a derivation from an existing specification. Maintainer approval is required
before it becomes normative.

Limits must combine safely:

- `instructionCountPerFunction <= instructionCountPackage`.
- `instructionCountPackage <= CODELengthBytes`.
- `functionCount * 262144` must not be allowed to imply an independent
  limit bypass; package instruction count remains the global upper bound.
- `localCount <= 4096` and `staticStackDepth <= 1024`.
- `callArgumentCount <= 1024` and target descriptor parameter count.
- Section maxima remain hard: package <= 256 MiB, individual section <=
  128 MiB, directory <= 1 KiB.

## 5. Static stack and control-flow verification

The shared decoder/verifier must:

1. Decode exactly one instruction at a time using canonical ULEB128 and exact
   `u8` enumerations.
2. Confirm instruction length and operand count.
3. Register instruction boundaries.
4. Reject unknown/reserved opcodes and canonical-encoding failures.
5. Resolve branch targets to instruction boundaries within the same function
   or top-level code stream.
6. Track stack height at each reachable offset.
7. Reject underflow before computing a successor height.
8. Reject heights above the approved static maximum.
9. Reject inconsistent stack heights at joins.
10. Reject fall-through past code length and unreachable bytecode.
11. Reject terminal instructions with successors.
12. Validate constant, symbol, local, function, and method indexes.
13. Enforce fixed or approved optional function arity.
14. Reject receiver misuse for `METHOD_CALL`.
15. Stop with a controlled diagnostic when any counter or work bound is reached.

Existing stack semantics come from ADR-013. No new opcode stack effect is
introduced.

Unresolved semantic cases:

- Whether a Top-Level Unit has an operand stack and entry point.
- Whether top-level code may contain `RETURN`.
- Whether top-level code may contain function calls.
- Whether top-level code may be multiple units.
- Whether unreachable code is always invalid or only unreachable after terminal
  instructions.
- The approved numeric static limits above.

### Function and method argument contract

ADR-013 states that `FUNCTION_CALL` carries an argument count and that
references, variadics, named arguments, and unapproved type semantics are
rejected. The function descriptor profile contains optional type/default
metadata and `BytecodeParameter` supports a default constant.

The repository therefore supports, in principle, scalar parameter defaults
that are constant-only. The exact approved call-arity contract is not fully
stated in one normative section. The recommended contract is:

- Required parameters have no default constant.
- Optional parameters have a trailing constant default.
- Variadic parameters are rejected.
- Named and unpacked call arguments are rejected.
- A call with `argc` must satisfy:
  `minimumRequiredArity <= argc <= parameterCount`.
- A required parameter may not follow an optional parameter.
- No parameter arity is inferred for `METHOD_CALL`: executable METHOD_CALL
  remains outside the accepted implementation profile until a method
  descriptor and receiver/argc contract is approved.

This is a proposed resolution for maintainer approval. It must not be reported
as already accepted.

## 6. Local Slot and Runtime Scope architecture

This proposal adopts the maintainer-approved logical model:

- A Top-Level Unit has a compile-time Local Slot layout owned by that Unit.
- A Function has a separate compile-time Local Slot layout owned by that
  Function.
- A Slot index is meaningful only within the Unit or Function that owns the
  Slot table.
- A Slot is a reference to a canonical variable identity in SYMB, not a
  Runtime variable or Scope.
- Runtime variable storage belongs to an active Scope/Environment.
- A Unit or Function activation resolves each declared Slot against the active
  Scope and binds the Slot index to the corresponding mutable variable cell.

The Scope model distinguishes:

| Concept | Scope of meaning |
|---|---|
| Unit ID | Package/Unit identity and entry-point context |
| Unit-local Slot index | Slot position within one Unit |
| Function-local Slot index | Slot position within one Function activation descriptor |
| Canonical variable identity | Exact PHP variable name, including case, resolved through SYMB |
| Active Scope/Environment | Runtime request or inherited include/function Scope |
| Variable binding/cell | Mutable value storage for a canonical identity in an active Scope |
| Function activation frame | One invocation's Function Slot bindings and control state |

The canonical variable identity is the exact PHP variable name. SYMB must
provide a canonical representation and preserve deterministic identity within
the package. Two Slot indexes in different owners may resolve to the same
binding only when they refer to the same canonical variable identity in the
same active Scope.

Direct entry of a Unit uses the Global Scope for the PHP request. Every
directly executed Unit in the same request resolves matching identities to
the same variable binding. A different request creates a separate request
Scope.

Function invocations create independent activation scopes for ordinary local
bindings. Different invocations do not share ordinary local variable cells.
An included/required Unit reuses the exact active caller Scope rather than
creating a Unit-owned Scope.

Include/Require is currently unsupported by the approved PHP subset:

- `docs/architecture/PHP-SUBSET.md` classifies Include/Require as unsupported.
- `CompatibilityAnalyzer.php` rejects Include/Require source execution.
- ADR-013 does not define an Include/Require opcode or serialized CODE
  representation.

Therefore this document defines the required scope architecture but does not
claim Include/Require execution support or invent an opcode. Include/Require
remains a separate maintainer decision for a future approved profile.

The following PHP features are not established by this proposal:

- `global` and `$GLOBALS`.
- Superglobals.
- Static local variables.
- Dynamic variable names.
- `get_defined_vars()`.
- `extract()` and `compact()`.

They must remain rejected unless a separate approved specification explicitly
defines them.

## 7. Top-Level Unit contract

ADR-013 states:

- `HALT` is permitted only for a top-level unit.
- `HALT` is rejected inside function descriptors.
- No top-level-unit representation is defined.
- No serialized CODE format is defined.
- The Phase 2 artifact is in-memory/inspection only.

This proposal recommends the minimum MVP decision:

- Exactly one Top-Level Unit in serialized CODE.
- Unit ID `0`.
- Unit has an ordered code stream with no function parameters or locals.
- Unit starts at stack height zero.
- `HALT` is legal only as the terminal instruction of the Top-Level Unit.
- `RETURN` is not legal in the Top-Level Unit unless explicitly approved.
- Function code streams do not contain `HALT`.
- The unit code stream may call approved statically resolved functions.
- Unit code range and function code ranges are disjoint, in-bounds, and do not
  overlap.
- Empty unit code is invalid.
- Top-level unit and function records are part of the serialized CODE proposal
  in `SPEC-SERIALIZED-CODE-PROPOSAL.md`.

The minimum decision has to be approved. It is not inferred from ADR-013.

Positive tests:

- Top-level unit containing `HALT` as terminal code is accepted.
- Top-level unit with valid function call and terminal `HALT` is accepted.
- Top-level unit branch targets remain instruction boundaries.

Negative tests:

- `HALT` inside a function code stream.
- Top-level unit missing or duplicated.
- Empty top-level unit.
- Top-level unit with trailing unreachable bytes or instruction.
- Overlapping unit/function ranges.
- Truncated unit range.
- `HALT` in a unit followed by instructions.
- Unit outside CODE bounds.

## 8. Local Slot and Scope examples

### Example A — Two Units share Global Scope

Unit A declares `$price`; Unit B declares `$total` and reads `$price`. If both
execute directly in the same PHP request, Unit A and Unit B Slot records refer
to the same canonical SYMB identity for `$price` and resolve it to the same
binding in the active Global Scope. Their Slot indexes may differ.

### Example B — Include/Require Unit

The Include/Require form is unsupported in the current approved subset.
Accordingly, no executable include or require behavior is approved. If a later
profile approves it, the included Unit must inherit the exact caller
Scope/Environment and expose writes to the caller's bindings.

### Example C — Include inside a Function

If Include/Require is later approved, an included Unit from inside a Function
must reuse that Function's active local Scope. It must not create a Unit-owned
Scope.

### Example D — Separate Function invocations

Ordinary function locals have separate bindings for separate invocations.
Function Slot indexes bind to the active activation frame rather than global
storage.

### Example E — Same Unit in different scopes

The same Unit's Local Slot table remains unchanged. Each execution binds it to
the current request or caller Scope, and must not retain values between
unrelated requests.

Static R-08 tests can validate deterministic Slot tables and SYMB references;
Runtime Scope binding and value sharing are Phase 4 tests.

## 9. R-08 acceptance traceability

| Requirement | Current evidence | Remaining implementation work | Required test | Expected failure | Source | Maintainer decision |
|---|---|---|---|---|---|---|
| Container limits unchanged | Implemented | Regressions only | 256 MiB/128 MiB/32/1 KiB boundaries | Controlled structural error | ADR-001/spec | None |
| Canonical ULEB | `OperandCodec` | Add serialized-CODE use | Truncated, overflow, noncanonical | `SPP-BC-*` controlled error | ADR-013, operand spec | None |
| Opcode and operand coverage | 21-opcode registry | Complete per-opcode tests | Valid/invalid forms | Controlled verifier error | ADR-013, opcode reference | None |
| Static stack depth | Existing joins/underflow | Add maximum and work bound | Depth over 1024 | Static resource error | ADR-013, proposed value | Numeric limit |
| Instruction count | No limit | Add package/function count | 262145 function instructions, 1000001 package instructions | Static resource error | Proposed | Numeric limit |
| Constant/symbol/function/local bounds | No complete count bounds | Add pool and descriptor bounds | Boundary+1 cases | Static resource error | Proposed | Numeric limits |
| Call argc fixed/optional | Some fixed-arity implementation exists | Clarify approved parameter defaults; reject variadic/named | Min/max/underflow/receiver cases | `SPP-BC-CALL-ARITY` | ADR-013, `IrValidator.php` | Optional/default rule |
| HALT top-level | ADR text only | Add top-level-unit representation and tests | Valid top-level/invalid function | Controlled verifier error | ADR-013 | Top-level Unit representation |
| Top-level boundaries | No serialized representation | Approve and implement only after approval | Empty/overlap/truncated/unit count | Structural or verifier error | Proposed | Representation decision |
| Unit/Function Local Slot tables | Existing local-count fields | Propose SYMB references and owner-local index tables | Duplicate/invalid Slot/SYMB, owner-local index boundary | Controlled verifier error | ADR-013; SYMB proposal | Slot layout and SYMB format decisions |
| Two Units sharing Global Scope | Scope model not serialized | Define no duplicate Runtime storage in descriptors | Static Slot/SYMB resolution examples | Verifier result only | Approved scope architecture | No additional format approval beyond SYMB |
| Include/Require scope inheritance | Unsupported subset | No implementation/format claim | Compiler rejects include/require | Unsupported construct diagnostic | PHP subset spec | Separate maintainer decision |
| Runtime limits | Phase 4 docs only | Do not implement in R-08 | N/A | N/A | Phase 4 spec | Separate Phase 4 decision |

## 10. Maintainer decisions required

1. Approve the recommended static numeric limits or replace each with an
   explicit value.
2. Approve whether default parameters allow lower call arity or all profile
   calls remain exactly fixed arity.
3. Approve the one-unit Top-Level Unit representation in the serialized CODE
   proposal.
4. Approve whether top-level code may call functions.
5. Approve whether unreachable code is rejected.
6. Approve the verification work/visited-state limit.
7. Approve the Unit/Function Local Slot descriptor layout and SYMB variable
   identity reference format.
8. Approve whether any future Include/Require support may be considered under
   the scope-inheritance model.
