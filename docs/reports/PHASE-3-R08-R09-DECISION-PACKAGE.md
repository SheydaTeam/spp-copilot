# Phase 3 R-08/R-09 Decision Package

**Status:** `READY_FOR_MAINTAINER_REVIEW`
**Scope:** Normative specification review only; no implementation authorization.
**Revision:** 2.0

## Final document manifest

| Deliverable | Revision | SHA-256 |
|---|---|---|
| `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md` | 1.0 | `7547a4102f3587a59187bdce053289def36934a61f875aeea8f9ed15347c4c7d` |
| `docs/specs/SPEC-SERIALIZED-CODE.md` | 1.0 | `ec31a0db2cb2a447c532d3b6a96bf0ae54c8586cd3647437fcfe305e2d1cc450` |
| `docs/proposals/PHASE-3-BYTECODE-RESOURCE-LIMITS-PROPOSAL.md` | Historical | `1f3d66133d73e16fb85521bf0677098f03bf1ca70afb058205300eb4f7f5691e` |
| `docs/proposals/SPEC-SERIALIZED-CODE-PROPOSAL.md` | Historical | `85751031e315068a7114fbf51b8976e680c1642ce374897c21452193eae45e9a` |

## 1. Final canonical specifications

The current normative proposal documents are:

- `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md`
- `docs/specs/SPEC-SERIALIZED-CODE.md`

The earlier files in `docs/proposals/` are historical proposals and must not
be treated as authoritative.

## 2. Maintainer-approved decisions

### D-01 Multiple Top-Level Units

- One PHP source file maps to one Unit.
- A package may contain multiple Units.
- Every Unit has a descriptor and bytecode stream.
- Unit IDs are deterministic.
- Unit ID is not execution order.

### D-02 Local Slots and Runtime Scope

- Unit and Function Slots are owner-local compile-time indexes.
- Slots bind to variable cells in an active Scope.
- Identical PHP variable names bind to the same variable cell in one active
  Scope.
- Unit ID alone does not create a Runtime Scope.
- Function invocations use activation Scope.
- Separate requests are isolated.
- Supported Include/Require must inherit exact caller Scope.

### D-03 Optional parameters

- Required and constant-default optional parameters are supported.
- Required parameters precede optional parameters.
- Variadic, reference, named, and unpacked arguments are unsupported.
- Call arity is:
  `minimumRequiredArity <= argc <= totalParameterCount`.
- Parameter count and argc are limited to 256 by the currently proposed binary
  contract, pending explicit resource-limit approval.

### D-04 Coordinated formats

CONS, SYMB, FUNC, and CODE are designed and validated together.

### D-05 CODE maximum

The complete serialized CODE section is exactly at most 16 MiB.

### D-06 Binary consistency

Approved:

- U32 CODE-local offsets and lengths.
- CODE-relative offsets.
- Stream-relative branch offsets.
- Four-byte Unit/Function Slot records.
- First parameterCount Function Slots correspond to parameters.
- Parameter ordinal is Slot ordinal.
- Parameter records hold default CONS index or required sentinel.
- Explicit CODE ownerUnitId.
- Exactly one owner Unit per Function.
- Exactly one CODE stream per Function descriptor.
- U32 sourceSymbolIndex into SYMB.
- Deterministic Unit IDs by canonical source identity.
- Raw PHP String bytes.
- FUNC owns Function metadata.
- CODE owns code-range metadata.
- No padding or unaccounted gaps.

## 3. Normative proposed binary contract

The remaining binary decisions are written in the new specs:

- CONS scalar and float encoding.
- SYMB category and source-path encoding.
- FUNC 40-byte descriptors, 8-byte parameter records, and 4-byte slot records.
- CODE 32-byte headers/Unit records/Function stream records.
- 32-byte CODE header and 32-byte Unit/Function record widths.
- Canonical stream, table, and gap rules.

These formats are recommended for approval. They are not accepted merely
because they appear in this package.

## 4. Remaining maintainer decisions

| Area | Exact question | Recommendation | Alternatives | Required revision/tests |
|---|---|---|---|---|
| Entry selection | Should entry eligibility be CODE flags plus external Unit ID selection? | External loader explicitly selects an entry-eligible Unit | Exactly one entry; META entry field; implicit first Unit | Add approved loader contract; entry/no-entry/multiple-entry tests |
| Numeric static limits | Which open resource values become normative? | 4096 Units/Functions, 256 params, 65,536 pools, 16 MiB constants, 1,000,000 package instructions | Lower/higher budgets | Benchmark 64-bit PHP 8.0-8.5; all maximum/maximum-plus-one tests |
| Verifier work bounds | Which state/worklist bounds are accepted? | 1,000,000 unique states, 2,000,000 insertions/processing | Distinct benchmark-derived limit | Benchmark linear, branch, and join workloads |
| Function registration | Are descriptors package-eager or Unit-initialized? | Package-eager descriptor registration for unconditional declarations | Unit activation registration | Conditional declaration, duplicate, cross-Unit call tests |
| Include/Require | Should Profile 1.0 support it? | Reject; requires a separate future opcode/resolver ADR | Static include opcode, dynamic include | Future include scope/circular/once tests |
| Float edge values | Which supported float values are serialized? | Finite, signed zero, and infinity; reject NaN | Reject signed zero/infinity | Compiler and oracle fixtures for edge values |
| SYMB encoding | Exact source/function/variable canonicalization? | Different rules in the serialized spec | Shared normalization | Case, Unicode, source path, duplicate tests |
| SMAP/CLAS/EXCP/IMPT | Supported or rejected? | Reject CLAS/EXCP/IMPT; defer SMAP | Future format/ADR | Unsupported-section and opcode tests |

## 5. Entry-point recommendation

Package Unit inventory and entry eligibility are separate:

- Unit inventory is every CODE Unit record.
- Entry eligibility is Unit flag bit 0.
- Direct Unit execution uses an externally supplied Unit ID.
- No loader may execute every Unit by serialization order.
- Include/Require execution is not Profile 1.0.

For WordPress, plugin/theme loading must name the entry Unit explicitly. Helper
Units remain package inventory without implicit execution.

## 6. Function registration recommendation

Because current AST support rejects Top-Level executable statements but supports
Function declarations, the proposed Profile 1.0 model is package-eager
registration:

- All Function descriptors are registered as package metadata.
- Duplicate names reject.
- Cross-Unit static calls resolve after all descriptors are registered.
- Conditional Function declarations are unsupported.
- Unit initialization declarations are unsupported until approved separately.

This is a recommendation. Package-eager semantics require a future normative
decision if it conflicts with PHP include/namespace behavior.

## 7. Include/Require status

Profile 1.0 is `NOT_SUPPORTED_IN_PROFILE_1_0`.

Existing evidence:

- No include opcode exists in ADR-013.
- CompatibilityAnalyzer rejects Include/Require.
- AST-to-IR has no Include/Require lowering.
- No Unit resolver, once tracking, or circular-inclusion semantics exists.

Future implementation would require a separate opcode/semantic ADR and Unit
resolver. It must preserve caller Scope inheritance and reject package-provided
filesystem paths.

## 8. Top-Level and unsupported semantics

- Currently supported Top-Level constructs: declarations only.
- Top-Level executable statements are currently rejected.
- HALT is legal only in Unit streams.
- HALT is invalid in Function streams.
- Unit fallthrough is allowed.
- Empty Unit streams are allowed.
- Top-Level RETURN is rejected.
- Function RETURN follows ADR-013.
- THROW consumes one value and terminal behavior follows ADR-013.
- Exception regions remain deferred.
- METHOD_CALL and CLAS are rejected.
- EXCP and IMPT are rejected.
- SMAP is deferred.
- Include/Require and dynamic Scope features are rejected.

## 9. Implementation dependency order

After approval:

1. Freeze remaining entry-point and registration decisions.
2. Approve numeric resource limits and benchmarks.
3. Approve CONS and SYMB.
4. Approve FUNC and CODE layouts.
5. Complete canonical shared Decoder/Verifier.
6. Implement serializers and parsers.
7. Validate serialized CODE only after signature success.
8. Re-run R-01 through R-07 and R-10.
9. Complete R-11.
10. Request R-12.

## 10. No implementation boundary

No PHP source, tests, fixtures, CI, accepted ADR, implementation behavior,
Runtime, VM, encryption, or Trust Ring work is authorized by this package.
