# Phase 3 R-08/R-09 Decision Package

**Status:** `READY_FOR_MAINTAINER_REVIEW`
**Scope:** Normative specification review only; no implementation authorization
**Revision:** 3.7

## 1. Canonical manifest

| Deliverable | Revision | Authority |
|---|---|---|
| `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md` | 1.7 | Canonical R-08 specification |
| `docs/specs/SPEC-SERIALIZED-CODE.md` | 1.8 | Canonical R-09 specification |
| `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md` | 3.7 | This decision package |

The files in `docs/proposals/` are historical references only and must not
be treated as authoritative.

## 2. Maintainer-approved decisions

| ID | Classification | Decision |
|---|---|---|
| D-01 | `MAINTAINER_APPROVED` | Multiple independent Top-Level Units may exist in one package. |
| D-02 | `MAINTAINER_APPROVED` | Unit and Function Local Slots are owner-local indexes bound to active Scope variable cells. |
| D-03 | `MAINTAINER_APPROVED` | Required and trailing constant-default optional parameters are supported; variadic, reference, named, and unpacked arguments are not. |
| D-04 | `MAINTAINER_APPROVED` | CONS, SYMB, FUNC, and CODE are coordinated formats. |
| D-05 | `MAINTAINER_APPROVED` | Complete serialized CODE section maximum is exactly 16 MiB. |
| D-06 | `MAINTAINER_APPROVED` | Binary consistency includes U32 CODE offsets, stream-relative branches, 4-byte Slot records, parameter-to-slot ordinal mapping, ownerUnitId, sourceSymbolIndex, and no unaccounted CODE gaps. |

## 3. Required before serializer/parser implementation

| Area | Classification | Exact question or contract | Current recommendation |
|---|---|---|---|
| 256 parameter limit | `RECOMMENDED_FOR_APPROVAL` | Approve 256 parameters per Function and 256-call argc. | Retain as a proposed limit until explicit approval. |
| Numeric static limits | `RECOMMENDED_FOR_APPROVAL` | Approve Unit, Function, instruction, pool, slot, stack, branch, and work budgets. | No numeric proposal is approved; benchmark evidence is required. |
| Verifier work bound | `DERIVED_BOUND` | `acceptedStateCount <= I`; `queueInsertionCount == acceptedStateCount`; successful `processingStepCount == acceptedStateCount`; early failure may process fewer; successor attempts <= 2I. | No fixed worklist limits are retained. |
| CONS float policy | Mixed: recommendation/unresolved | Finite and signed zero are recommendations. +/− infinity is unresolved. NaN has a proposed rejection. | Infinite-value approval is a Maintainer decision. |
| CONS/SYMB canonical format | `RECOMMENDED_FOR_APPROVAL` | Exact record, ordering, identity, and length rules. | Approve only after the explicit format review. |
| FUNC layout | `RECOMMENDED_FOR_APPROVAL` | 32-byte header, 40-byte descriptors, 8-byte parameters, 4-byte Slots. | Candidate layout in the canonical serialized spec; no approval until maintainer review. |
| Array and expression defaults | `UNRESOLVED` | Are array and other PHP constant-expression defaults in Profile 1.0? | Exclude them; no array constant format is added. |
| Entry selection | `UNRESOLVED` | No-entry, multiple-entry, internal selection, and authorized selector. | External loader policy remains separate from serialization. |
| Function registration | `UNRESOLVED` | Package-eager versus Unit-initialized registration, cross-Unit calls, conditional declarations, registration collisions and runtime behavior, and serialization-order effects. | Package-eager registration is a recommendation only. |
| Duplicate FUNC descriptor identity | `RECOMMENDED_FOR_APPROVAL` | Proposed structural rejection of multiple descriptors for the same canonical Function identity; not an accepted rule and distinct from runtime registration semantics. | Duplicate SYMB category-1 records reject; duplicate FUNC descriptor rejection remains proposed. |
| Unit fallthrough | `UNRESOLVED` | Normal termination, implicit HALT, or empty/declaration-only only. | Keep open; ADR-013 does not settle it. |
| RETURN/THROW ownership | `UNRESOLVED` | Top-Level Unit versus Function ownership and THROW owner scope. | HALT is Unit-only; ADR-013 does not settle RETURN or THROW owner scope. |
| Function name resolution | `UNRESOLVED` | Namespace, fully qualified, use-function alias, ASCII/non-ASCII mapping. | Proposal documents source shapes; no broad PHP grammar or Unicode rule is approved. |
| Dynamic callable/method support | `UNRESOLVED` | Whether to add support in a later profile. | Profile 1.0 rejects METHOD_CALL and dynamic callable identities. |

## 4. Deferred until Runtime implementation

| Area | Classification | Deferral |
|---|---|---|
| Execution step limits | `UNRESOLVED` | Runtime implementation may set or propose separate limits. |
| Call-frame/recursion limits | `UNRESOLVED` | Deferred from static serialization approval. |
| Dynamic allocation, string/array growth | `UNRESOLVED` | Deferred. |
| Runtime memory limits | `UNRESOLVED` | Separate from serialized and verifier memory. |
| Native-call limits | `UNRESOLVED` | Requires the Trust Ring/Native Bridge contract. |
| Runtime Scope behavior | `MAINTAINER_APPROVED` only architecture; execution mechanics are deferred. | Scope architecture is approved; Runtime mechanics are Phase 4. |

## 5. Normalized decision inventory

Every item in this package uses one of:

- `MAINTAINER_APPROVED`
- `RECOMMENDED_FOR_APPROVAL`
- `UNRESOLVED`
- `BLOCKED_BY_MISSING_EVIDENCE`
- `DERIVED_BOUND`

`DERIVED_BOUND` means a mathematical relationship established by approved
structural or algorithmic rules. It is not an independent approved numeric
resource limit.

### Approved

- D-01 through D-06.
- D-06 also includes raw PHP string bytes and deterministic Unit IDs.

### Recommended for approval

- 256 parameter limit.
- 256-call argc limit.
- Static numeric resource budgets.
- CONS/SYMB/FUNC/CODE candidate layouts.
- Finite and signed-zero float serialization.
- NaN rejection.
- Package-eager registration as a recommendation only.
- Entry-eligible CODE flag with external loader selection.
- Duplicate canonical identities in multiple FUNC descriptors may be rejected
  only after explicit maintainer approval.

### Unresolved

- Positive/negative infinity serialization.
- Array and other constant-expression defaults in Profile 1.0.
- Entry-selection unanswered cases.
- Function registration semantics.
- Unit fallthrough.
- Exact benchmark-derived resource thresholds.
- Final Unit end-of-stream behavior.
- RETURN Top-Level/Function ownership and THROW owner scope.
- Function name resolution for namespaces, imports, aliases, and non-ASCII names.
- Exact non-ASCII PHP Function and Variable identifier grammar.
- Unit initial operand-stack height if ADR-013 is not sufficient authority.
- Exact pre-terminal Stack Heights and leftover-stack behavior for RETURN,
  THROW, and HALT.
- Minimum CODE `unitCount`, because neither ADR-001 nor ADR-013 establishes
  that at least one Unit is mandatory.

### Blocked by missing evidence

- Promotion of numeric static limits that require benchmark evidence.
- Fixture results labeled compiler-generated until compiler evidence exists.
- Exact terminal leftover-stack/preterminal Stack Height evidence.

## 6. Entry selection

The unanswered cases remain explicit:

- A package with no entry-eligible Unit.
- A package with multiple entry-eligible Units.
- Whether a non-entry-eligible Unit can be selected by an internal loader.
- Who is authorized to select the Unit ID.

Entry eligibility is a CODE Unit flag; it is not a runtime selection result.
External loader policy is not specified or approved here.

## 7. Function registration

The unresolved contract is:

- Package-eager or Unit-initialized registration.
- Duplicate Function identity handling.
- Cross-Unit static Function Calls.
- Conditional declarations.
- Whether Unit serialization order affects registration.

Package-eager registration remains a recommendation, not accepted behavior.
Duplicate SYMB category-1 records reject because canonical SYMB records cannot
contain duplicate identities. Multiple FUNC descriptors referring to the same
canonical identity are a separate recommendation: reject only if the
maintainer approves that rule.

## 8. Unit fallthrough

ADR-013 permits or rejects individual opcode behavior but does not settle Unit
fallthrough. This package leaves open whether end-of-Unit means:

- normal Unit termination,
- implicit HALT, or
- fallthrough only for empty/declaration-only Units.

## 9. Profile 1.0 defaults and floats

Profile 1.0 optional defaults are proposed to allow only scalar/null CONS
types. Array defaults and other PHP constant-expression defaults remain
explicitly open. No array constant serialization is approved.

Finite floats, positive zero, and negative zero are recommendations.
Positive infinity and negative infinity are unresolved. NaN is rejected.

## 10. Forward validation and work accounting

Validation uses two bounded passes:

1. Parse fixed headers and bounded record areas and register local identities.
2. Resolve cross-section references and verify layouts, counts, limits,
   instruction boundaries, control flow, and all invariants.

The fixed old worklist values are removed. For package
`instructionBoundaryCount = I`:

- State Map key: `(ownerStreamKind, ownerIndex, streamOffset)`;
  value: one accepted `stackHeight`.
- `acceptedStateCount <= I`
- `I` counts decoded opcode-start offsets only; operand offsets and spans are
  tracked separately, if needed, and are not Instruction Boundaries.
- `queueInsertionCount == acceptedStateCount` after the complete insertion
  phase
- On successful verification,
  `processingStepCount == acceptedStateCount`
- On early failed verification,
  `processingStepCount < acceptedStateCount` may hold
- `successorEdgeAttemptCount <= 2I`

The factor two derives from `JUMP_IF_FALSE`, the only ADR-013 branch opcode
with two successors. A state is not reinserted or reprocessed after acceptance.
All verifier roots are accepted states and are included in queue insertions.

The 1,000,000 accepted-state proposal is redundant under the 1,000,000
package Instruction proposal and is not an independent approved limit.
METHOD_CALL is rejected before executable CFG verification and contributes no
accepted executable successor. The approved executable ADR-013 opcode profile
has maximum two successor attempts at JUMP_IF_FALSE.
The package-wide proposed 1,000,000 Instruction limit is not approved.

## 11. Empty Unit and compiler compatibility

The compiler currently rejects Top-Level executable statements. Declaration-only
source files may be represented by zero-length Unit streams. HALT-only Unit
streams are a separate valid proposed form. No fixture is compiler-generated
unless exact compiler evidence exists.

## 12. Terminal ownership

ADR-013's opcode table and verifier text establish:

- `HALT` is Unit-only.
- `RETURN` and `THROW` have terminal stack behavior but ADR-013 does not settle
  every Top-Level/Function owner restriction. `RETURN` and `THROW` ownership
  remain unresolved where a proposed profile rule depends on a separate owner
  constraint.
- `RETURN` accepts only flags `0` and `1`: flag `0` has Stack Effect
  `0 -> terminal`; flag `1` has `1 -> terminal`. ADR-013 does not establish
  a more exact pre-terminal Stack Height or leftover-value rule.
- `THROW` has Stack Effect `1 -> terminal` and consumes one Throwable value.
  This is static stack-height validation; no static Throwable type verifier is
  established. Actual Runtime Throwable-type validation is separate. ADR-013
  does not establish a Unit/Function owner restriction.
- `HALT` has Stack Effect `0 -> terminal` and does not consume a value.
  Whether remaining stack values are permitted is unresolved.
- Reaching end-of-range in a Function is invalid when it is an unreached
  fallthrough beyond the Function code range; see ADR-013 verifier rejection
  text.

Unit end-of-stream remains unresolved and is not implicit HALT.
A branch to the final Unit offset is invalid unless that offset is an actual
instruction boundary in the same owner stream.

## 13. FUNC structural consistency

For R-09 implementation candidates:

- `functionSlotCount >= totalParameterCount`.
- Parameter ordinals below `requiredParameterCount` use the required sentinel
  `0xffffffff`.
- Optional ordinals use valid allowed CONS indexes, never `0xffffffff`.
- `requiredParameterCount <= totalParameterCount`.
- Duplicate canonical SYMB records reject.
- Multiple FUNC descriptors referring to the same canonical identity are a
  separate `RECOMMENDED_FOR_APPROVAL` recommendation, not an approved rejection.

Float fixtures use G-14 through G-19 for finite, positive zero, negative zero,
positive infinity, negative infinity, and NaN, respectively.

SYMB canonicalization uses one encoder rule: lowercase every ASCII `A-Z` to
`a-z` before serialization. Stored canonical ASCII uppercase Function-name
bytes reject. Variable names require exactly one leading `$` and no additional
`$` in the identifier body. Non-ASCII identifier grammar remains unresolved.
Source-path sorting uses exact stored canonical path bytes with no Unicode
normalization or byte transformation.

## 14. Section presence

ADR-001, "Section directory", lines 54-85 of
`docs/architecture/ADR/ADR-001-SPB-HEADER.md`, identifies the required
constant-pool Section by prose as `CONST`, but the exact four-byte Directory
Type field cannot contain that five-byte ASCII label.

The read-only forensic resolution is `RESOLVED_AS_DOCUMENTATION_NAMING`.
The canonical wire identifier is `CONS` (`43 4F 4E 53`);
`SPPCONS1` remains the payload magic and `CONST` remains the bytecode opcode.
ADR-001's prose should receive a later maintainer-authorized editorial amendment.

Exactly one instance of `META`, `CONS`, `SYMB`, `CODE`, and `SIGN` is required.
`CLAS`, `FUNC`, `EXCP`, and `IMPT` are conditional at the general container
level, and `SMAP` is optional. Duplicate IDs reject. The minimum Section count
is five; maximum is 32. For Profile 1.0, `FUNC` is present if and only if CODE
contains Function Streams. `CLAS`, `EXCP`, and `IMPT` are unsupported and must
not occur in a valid Profile 1.0 package. Unknown mandatory Sections reject;
unknown optional Sections may be skipped only after the directory fields,
bounds, alignment, padding, and signature-manifest entry have been validated,
as required by ADR-001. No unknown-Section placement or ordering rule is added.

- `CONS`: required. A 32-byte payload header with zero records is
  permitted by the proposed R-09 schema; a zero-length payload is not.
- `SYMB`: required. A 32-byte payload header with zero symbols is permitted
  by the proposed R-09 schema; a zero-length payload is not.
- `CODE`: required. It has a 32-byte header; Unit count semantics remain
  subject to the existing Unit/entry decisions.
  The minimum `unitCount` is unresolved; a zero-count payload is not declared
  structurally or semantically valid by ADR-001 or ADR-013.
- `FUNC`: absent for zero Function Streams and present for at least one.
  Descriptor count, stream count, and one-to-one mapping must agree.

The proposed structural rejection of duplicate FUNC descriptors with the same
canonical Function identity is `RECOMMENDED_FOR_APPROVAL`, not accepted.
It is separate from the broader `UNRESOLVED` Function Registration contract:
package-eager versus Unit-initialized registration, cross-Unit calls,
conditional declarations, registration collisions and runtime behavior, and
serialization-order effects.

If a CONS or SYMB reference exists while its required Section is absent,
the package is invalid. The outer ADR requires the Sections, so absence is a
container/presence conflict rather than an optional payload behavior.
Trailing bytes are rejected for CONS, SYMB, FUNC, and CODE.

## 15. ADR-013 source references

The exact approved source is
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md`:

- "Instruction encoding and offsets", lines 34-43:
  operand encodings and branch offset basis.
- "Profile 1.0 opcode table", lines 48-74:
  complete Profile 1.0 opcode list, operands, stack effects, and control flow.
- "The verifier must reject", lines 118-129:
  invalid branches, stack heights, code ranges, and fall-through.
- "Stack-height analysis", lines 131-133:
  Function entry height zero, join height equality, terminal no-successor
  behavior.

ADR-013 does not specify Unit root height or Unit end-of-stream fallthrough.

## 16. Implementation dependency order

The following decisions must be resolved before serializer/parser
implementation:

1. Entry selection and Function registration contracts.
2. Numeric static limits and 256-parameter approval.
3. FUNC layout and exact offset rules.
4. CONS/SYMB canonical identities and float policy.
5. CODE layout and exact Section-length validation.
6. Forward-pass validation and bounded work limits.

Runtime implementation is a separate later authorization.

## 17. Specification vs implementation boundary

Specification approval and implementation authorization are separate. This
revision does not approve an ADR, does not authorize Phase 4, and changes no
PHP implementation, test, fixture, CI workflow, Runtime component, VM, or
serializer/parser code.
