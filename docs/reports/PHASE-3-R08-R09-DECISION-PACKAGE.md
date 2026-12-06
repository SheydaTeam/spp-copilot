# Phase 3 R-08/R-09 Architecture Decision Package

**Status:** `READY_FOR_MAINTAINER_REVIEW`

**Scope:** Proposal and maintainer decision package only. No implementation
authorization.

## Revision history

| Revision | Date | Status | Change |
|---|---|---|---|
| 1.0 | 2026-12-05 | Ready for review | Initial R-08/R-09 blocker package |
| 1.1 | 2026-12-06 | Ready for review | Added approved D-01 through D-05 and coordinated binary-format recommendations |

## Final revision hashes

| Document | Revision | SHA-256 |
|---|---|---|
| `docs/proposals/PHASE-3-BYTECODE-RESOURCE-LIMITS-PROPOSAL.md` | 1.2 | `24462c1ab5294191faa682afdca0570d093934c230c06688dfe5c7133504b6f3` |
| `docs/proposals/SPEC-SERIALIZED-CODE-PROPOSAL.md` | 1.2 | `0f664ec1264d5162803473d06ef48e5b1870c70155f2eaf84b2ff1062445bd13` |


## 1. Executive summary

ADR-013 provides the accepted opcode profile but no serialized `CONS`, `SYMB`,
`FUNC`, or `CODE` payload formats. This package resolves or recommends concrete
formats and limits without modifying accepted ADRs or implementing them.

The existing implementation provides:

- `InstructionDecoder` and canonical ULEB decoding.
- `OpcodeRegistry` and stack effects.
- `BytecodeVerifier` for in-memory function bytecode.
- `ConstantPool`, `SymbolPool`, and fixed/optional parameter descriptors.
- `IrValidator` rejection of reference and variadic parameters.
- Rejection of Include/Require and top-level executable statements in current
  compatibility analysis.

The package is complete enough for maintainer review if the decisions listed
below are approved or replaced.

## 2. Already approved decisions

These decisions are `MAINTAINER_APPROVED` and are not reopened:

1. **Multiple Top-Level Units:** one PHP source file maps to one Unit and a
   package may contain multiple Units.
2. **Local Slot/Scope:** Unit and Function Slot indexes bind to variable cells
   in an active Scope; Slots are not Runtime storage.
3. **Optional parameters:** required parameters precede trailing constant
   defaults; variadic/reference/named/unpacked arguments are unsupported.
4. **Coordinated formats:** CONS, SYMB, FUNC, and CODE are designed together.
5. **CODE size:** complete serialized CODE section maximum is 16 MiB.

Call arity is normative:

`minimum_required_arity <= argc <= total_parameter_count`

## 3. Recommended decisions requiring approval

### A. Unit identity and entry point

**Recommendation:** use a unique contiguous `u32` Unit ID, a 16-byte source
identity digest, and an entry flag in the CODE Unit record.

**Rationale:** separates package Unit inventory from entry status and avoids
using Unit order as execution order.

**Alternatives:**

- Exactly one entry Unit: simpler but rejects approved multi-entry loading use
  cases.
- Entry metadata in META: avoids CODE ownership but duplicates source identity
  and Unit cross-references.
- Entry selection as external loader policy only: leaves package loader semantics
  unspecified.

**Normative proposal:**

- Unit records are canonical in Unit ID order.
- Unit IDs are unique and contiguous.
- One or more Units may set entry flag 1.
- Source identity is the first 16 bytes of the documented source-unit digest.
- Unit order does not establish execution order.
- Direct entry uses the active Global/Request Scope.
- Include/Require execution is deferred and not implemented.

**Required tests:** duplicate Unit ID/source identity, no entry Unit, multiple
entry Units, direct entry, Unit order independence.

**Status:** `RECOMMENDS_MAINTAINER_APPROVAL`.

### B. PHP variable Scope

**Recommendation:** support Top-Level and Function ordinary variables only.

Supported:

- Top-Level variable read/write through Unit slots.
- Function-local variable read/write through Function slots.
- Shared binding of identical variable names when Units execute in one Scope.
- Request isolation.

Rejected:

- `global`, `$GLOBALS`, superglobals.
- Static local variables.
- Dynamic variable names.
- `get_defined_vars()`, `extract()`, `compact()`.
- Include/Require.

**Alternatives:** implement broader Scope behavior now would require additional
opcode and environment contracts and would be outside Profile 1.0.

**Normative proposal:** SYMB category 2 owns canonical variable identity.
Unit/FUNC slot tables map owner-local indexes to those identities. Runtime
Scope storage is future execution-context implementation, not a second Slot
storage system.

**Required tests:** two Unit slots sharing one variable, separate request
Scopes, function activation isolation, unsupported feature rejection.

**Status:** `RECOMMENDS_MAINTAINER_APPROVAL`.

### C. Include/Require

**Recommendation:** reject Include/Require in Profile 1.0.

Evidence:

- ADR-013 has no include opcode.
- CompatibilityAnalyzer rejects Include/Require as `php.eval`.
- No Unit resolution or initialization contract exists.
- Existing source compiler only accepts local source compilation.

**Alternatives:**

- Add a static include opcode and package Unit mapping: requires ADR amendment
  and Package resolver semantics.
- Resolve source paths at Runtime: prohibited by package-provided arbitrary
  path and deterministic package-boundary requirements.
- Interpret include dynamically: no approved contract and too broad for
  Profile 1.0.

**Normative proposal:** static/dynamic include/require, once variants,
circular inclusion, missing Unit, included return values, and initialization
state remain unsupported and rejected.

**Status:** `NOT_SUPPORTED_IN_PROFILE_1_0`.

### D. Top-Level terminal semantics

**Recommendation:** allow empty Units, allow fallthrough, permit terminal HALT
but do not require it, and reject Top-Level RETURN.

**Rationale:** preserves ADR-013's HALT rule and avoids assigning PHP return
semantics to top-level source.

**Alternatives:**

- HALT mandatory: simpler terminal rule but incompatible with ordinary source
  that can fall through.
- Top-Level RETURN value: requires a return-value/entry-result contract.
- No HALT: would preserve ADR-013 but remove a tested explicit terminal Unit
  behavior.

**Normative proposal:**

- Unit starts empty stack height.
- Fallthrough end is valid.
- HALT is terminal and legal only in Unit streams.
- HALT after other instructions is terminal; trailing instructions reject.
- RETURN is rejected in Profile 1.0 Units.
- THROW behavior in a Unit requires an approved exception-region profile and
  is rejected.
- Top-Level FUNCTION_CALL is allowed if statically resolved.
- Branch targets remain inside the Unit.
- All instruction streams reject unreachable code.

**Status:** `RECOMMENDS_MAINTAINER_APPROVAL`.

### E. Optional parameters and call arity

**Recommendation:** implement the approved range exactly and preserve one
canonical owner:

- required count and total count in FUNC;
- default CONS indexes in FUNC parameter records;
- call argc in FUNCTION_CALL;
- validation in Compiler and shared BytecodeVerifier.

**Normative proposal:**

- Required parameters precede optional parameters.
- Optional default is only scalar/null CONS.
- `minimumRequiredArity <= argc <= parameterCount`.
- Missing optional arguments receive descriptor defaults.
- Missing required argument, too many arguments, variadic, reference,
  named, and unpacked arguments reject.
- METHOD_CALL does not inherit this contract.

**Status:** approved rule; binary owner/layout is `RECOMMENDS_APPROVAL`.

### F. Static resource limits

The resource proposal recommends:

| Limit | Recommended value |
|---|---:|
| CODE section | 16 MiB approved |
| Unit count | 4,096 |
| Function count | 4,096 |
| Unit slots | 4,096 per Unit; 262,144 aggregate |
| Function slots | 4,096 per Function; 262,144 aggregate |
| Parameters | 256 per Function; 65,536 aggregate |
| Constants | 65,536; 16 MiB aggregate |
| Symbols | 65,536; 8 MiB aggregate |
| Instructions per Unit/Function | 262,144 |
| Instructions per package | 1,000,000 |
| Static stack depth | 1,024 |
| Call argument count | 1,024 |
| Branch targets/package | 262,144 |
| Unique verifier states | 4,194,304 |
| Worklist insertions | 8,388,608 |
| Worklist processing steps | 8,388,608 |

No benchmark evidence currently justifies these values. They are concrete
budget recommendations and require benchmark/machine-review evidence before
adoption.

**Alternatives:** lower limits reduce memory and compile cost but increase
compatibility risk; higher limits increase work/DoS exposure. Container hard
limits remain unchanged in either case.

**Status:** `RECOMMENDS_MAINTAINER_APPROVAL`.

### G. Binary layout

The companion serialized-CODE proposal recommends exact layouts:

- CONS: 32-byte header; 8-byte record prefix; scalar/null payload types.
- SYMB: 32-byte header; variable-width records; function/variable/source categories.
- FUNC: 32-byte header; 40-byte descriptors; 8-byte parameter records;
  4-byte Local Slot records.
- CODE: 32-byte header; 48-byte Unit records; 32-byte Function stream records;
  8-byte Unit Slot records; no instruction padding.

The layouts agree on:

- zero-based u32 indexes;
- u32/64-bit big-endian offsets;
- canonical ULEB32 operands;
- one canonical owner for Function metadata;
- one canonical owner for code ranges;
- two-pass bounded reference resolution.

**Alternatives:**

- Reuse existing in-memory object serialization: rejected due to PHP types,
  unstable representation, and no byte-exact canonical encoding.
- JSON: rejected due to duplicate-key, number, and locale ambiguity.
- Variable-width TLVs: rejected for this initial profile because fixed records
  simplify bounded parsing and deterministic offsets.

**Status:** `RECOMMENDS_MAINTAINER_APPROVAL`.

## 4. Source of truth matrix

| Field | Canonical owner |
|---|---|
| Constant value/type | CONS |
| Variable/function/source identity | SYMB |
| Function parameter metadata | FUNC |
| Function default constants | FUNC + CONS index |
| Function Local Slot layout | FUNC |
| Unit Local Slot layout | CODE |
| Unit source identity | CODE |
| Entry designation | CODE Unit flags |
| Function code stream range | CODE |
| Instruction bytes | CODE |
| Stack effects/opcodes/operands | ADR-013 and shared registry |

No accepted field is duplicated as an independent value. CODE references FUNC
descriptors by function stream index, and FUNC references CODE by
`codeStreamIndex`.

## 5. Unsupported sections and opcodes

| Item | Classification | Profile behavior |
|---|---|---|
| METHOD_CALL | Unsupported in Profile 1.0 | Reject serialized instruction |
| CLAS | Rejected | Reject present section |
| EXCP | Rejected | Reject present section |
| IMPT | Rejected | Reject present section |
| SMAP | Deferred | Format unapproved; require an explicit future decision |
| Include/Require | Unsupported | Reject at Compiler boundary |
| Arrays/objects/native calls/closures | Not implemented | Existing opcode profile rejects them |

No candidate opcode ID is made normative.

## 6. Validation pipeline

The implementation sequence must be:

1. Parse and bound SPB input.
2. Parse structural container and section directories.
3. Complete Native-Sodium preflight.
4. Verify the detached package signature.
5. Parse/validate serialized CONS/SYMB/FUNC/CODE.
6. Decode and statically verify instructions.
7. Initialize execution context only after success.

Structural parsing may expose raw CODE bytes before signature verification.
It must not decode instructions or initialize execution context.

## 7. Implementation dependency order

After maintainer approval:

1. Freeze these format decisions.
2. Approve or revise static limits.
3. Approve entry-point/Top-Level Unit semantics.
4. Approve Include/Require rejection or a separate include ADR/opcode profile.
5. Approve CONS.
6. Approve SYMB.
7. Approve FUNC.
8. Approve CODE and cross-section relationships.
9. Complete the shared canonical Decoder/Verifier.
10. Implement serializers and parsers.
11. Add post-signature serialized-CODE validation.
12. Re-run R-01 through R-07 and R-10.
13. Complete R-11 matrix and absence evidence.
14. Request R-12.

The four primary binary formats can be reviewed independently only if they
still remain coupled in final cross-reference approval.

## 8. Required approval questions

Maintainer approval is specifically requested for:

1. Entry Unit and source identity model.
2. Top-Level fallthrough, empty Unit, HALT, and RETURN policy.
3. Scope and unsupported PHP feature boundary.
4. Include/Require rejection in Profile 1.0.
5. Exact CONS/SYMB/FUNC/CODE layouts.
6. Cross-section index widths and table offsets.
7. Numeric static limits.
8. Unsupported/reserved section behavior.
9. Whether any new ADR or opcode amendment is required.

Decisions already approved are not among these questions.

## 9. Specification boundaries

- No accepted ADR is changed.
- No PHP source or test implementation is included.
- No signature provider, Trust Ring, custom key validator, encryption, license,
  VM, or Runtime implementation is added.
- No candidate include opcode or candidate METHOD_CALL implementation is
  normative.
- Any method-call executable profile or Include/Require profile requires a
  separate approved ADR.

## 10. Required fixture matrix

Proposal fixtures include:

1. One empty/HALT Unit.
2. Multiple Units.
3. Units with Functions.
4. Shared constants.
5. Required parameters.
6. Trailing optional parameters.
7. Omitted/missing/too-many arguments.
8. Variadic/reference/named/unpacked rejection.
9. Unit and Function slots.
10. Duplicate Unit/Function identities.
11. Overlapping ranges.
12. Top-Level HALT and Function HALT rejection.
13. Invalid slot/constant/symbol/function references.
14. Invalid branch target, truncated ULEB, noncanonical ULEB, unknown opcode,
    and trailing bytes.
15. Exactly 16 MiB CODE and 16 MiB plus one byte.
16. Aggregate resource-boundary valid and overflow cases.

All fixture bytes and counts require independently checked reproduction before
acceptance. This package does not create actual fixtures.

## 11. Stop status

**Final status:** `READY_FOR_MAINTAINER_REVIEW`

No implementation, accepted ADR change, or Phase 4 work is authorized by this
decision package.
