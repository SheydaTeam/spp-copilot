# Phase 3 R-08/R-09 Decision Package

**Status:** `READY_FOR_MAINTAINER_REVIEW`
**Scope:** Normative specification review only; no implementation authorization
**Revision:** 3.0

## 1. Canonical manifest

| Deliverable | Revision | Authority |
|---|---|---|
| `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md` | 1.1 | Canonical R-08 specification |
| `docs/specs/SPEC-SERIALIZED-CODE.md` | 1.1 | Canonical R-09 specification |
| `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md` | 3.0 | This decision package |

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
| Verifier work bound | `UNRESOLVED` | Fixed accepted-state/worklist values or derived formula. | Use `<= I` accepted states and `<= 1 + 2I` successor insertions until evidence exists. |
| CONS float policy | `UNRESOLVED` | Infinity and signed-zero behavior. | Finite and signed zero proposed valid; +/− infinity unresolved and proposed reject; NaN reject. |
| CONS/SYMB canonical format | `RECOMMENDED_FOR_APPROVAL` | Exact record, ordering, identity, and length rules. | Approve only after the explicit format review. |
| FUNC layout | `RECOMMENDED_FOR_APPROVAL` | 32-byte header, 40-byte descriptors, 8-byte parameters, 4-byte Slots. | Candidate layout in the canonical serialized spec; no approval until maintainer review. |
| Array and expression defaults | `UNRESOLVED` | Are array and other PHP constant-expression defaults in Profile 1.0? | Exclude them; no array constant format is added. |
| Entry selection | `UNRESOLVED` | No-entry, multiple-entry, internal selection, and authorized selector. | External loader policy remains separate from serialization. |
| Function registration | `UNRESOLVED` | Package eager/Unit initialized, duplicates, cross-Unit calls, conditionals, serialization order. | Package eager is a recommendation only. |
| Unit fallthrough | `UNRESOLVED` | Normal termination, implicit HALT, or empty/declaration-only only. | Keep open; ADR-013 does not settle it. |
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

### Unresolved

- Verifier fixed worklist bounds.
- Positive/negative infinity serialization.
- Array and other constant-expression defaults in Profile 1.0.
- Entry-selection unanswered cases.
- Function registration semantics.
- Unit fallthrough.
- Exact benchmark-derived resource thresholds.
- Whether a fixed package instruction count and fixed accepted-state count are
  independent or derived bounds.

### Blocked by missing evidence

- Promotion of numeric static limits to normative status.
- Promotion of finite/signed-zero float proposals to approved status.
- Fixture results labeled compiler-generated until compiler evidence exists.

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

The fixed old worklist values are removed. The derived recommended procedure
is at most `I` accepted states and `1 + 2I` successor insertions, with `I`
package instruction boundaries.

## 11. Empty Unit and compiler compatibility

The compiler currently rejects Top-Level executable statements. Declaration-only
source files may be represented by zero-length Unit streams. HALT-only Unit
streams are a separate valid proposed form. No fixture is compiler-generated
unless exact compiler evidence exists.

## 12. Implementation dependency order

The following decisions must be resolved before serializer/parser
implementation:

1. Entry selection and Function registration contracts.
2. Numeric static limits and 256-parameter approval.
3. FUNC layout and exact offset rules.
4. CONS/SYMB canonical identities and float policy.
5. CODE layout and exact Section-length validation.
6. Forward-pass validation and bounded work limits.

Runtime implementation is a separate later authorization.

## 13. Specification vs implementation boundary

Specification approval and implementation authorization are separate. This
revision does not approve an ADR, does not authorize Phase 4, and changes no
PHP implementation, test, fixture, CI workflow, Runtime component, VM, or
serializer/parser code.
