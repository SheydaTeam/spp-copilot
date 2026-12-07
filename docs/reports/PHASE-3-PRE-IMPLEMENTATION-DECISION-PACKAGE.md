# Phase 3 Pre-Implementation Decision Package

- **Status:** `READY_FOR_MAINTAINER_REVIEW`
- **Document revision:** 1.0
- **Prepared:** 2026-12-07
- **Repository snapshot reviewed:** `631b5d584ec0eac50d8da0e2bb9067bfb5a40af1`
- **Phase 3 implementation authorization:** NOT GRANTED
- **Phase 4 authorization:** NOT GRANTED

This report consolidates decisions and evidence needed before a separate
Phase 3 implementation-authorization review. It does not approve any proposed
rule, authorize implementation, change an accepted document, or amend an ADR.
Line references point to the files at the snapshot above.

## 1. Executive summary

The accepted R-08/R-09 documents establish the revision baseline, but do not
promote every rule in those documents to an accepted rule. D-01 through D-06
remain the only newly explicit maintainer-approved R-08/R-09 decisions in the
Decision Package; the exact 16 MiB complete CODE Section maximum is approved.
The Decision Package separately marks canonical CONS/SYMB formats, the FUNC
layout, 256-parameter limits, and other numeric limits as recommendations, and
retains multiple semantic questions as unresolved. See the classifications in
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:18-57,59-112`.

The minimum matters to resolve before deterministic serialized-code
implementation are the candidate wire layouts and their valid/invalid
boundaries; Unit count and verifier semantics; default and float policies;
symbol/source identity rules; and cross-reference/call resolution. Several
Runtime-facing questions can be deferred, but the Decision Package currently
lists Entry Selection and Function Registration among decisions required
before serializer/parser implementation
(`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:29-46,314-327`).
A maintainer should explicitly split structural/static requirements from
Runtime-only behavior rather than silently treating that dependency as
removed.

The current implementation has additional issues independent of open
decisions: `packages/compiler/src/Spp/Package/SpbContainer.php` enforces
unknown-optional Section ordering from
an unapproved draft; the in-memory verifier queues duplicate successor states
and accepts `METHOD_CALL`; and there is no serialized CONS/SYMB/FUNC/CODE
implementation. No source changes are proposed in this report.

## 2. Accepted baseline and rule-acceptance model

The accepted baseline hashes were recomputed at the reviewed HEAD:

| Document | Revision | SHA-256 | Result |
|---|---:|---|---|
| `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md` | 1.7 | `63897afabccd7f3a6ff66b8dbe2a0b115ebc031f69c07d4f669b8c17f0219bfb` | Match |
| `docs/specs/SPEC-SERIALIZED-CODE.md` | 1.8 | `b479ce3a1d41097bbe98a19cea4e564c52f1fa2af0f0ec26a813f61fb34a9923` | Match |
| `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md` | 3.7 | `32ba3110ef98d50747fc14893f0dbb56118784fad8edfc9ce39dd8da64453e0a` | Match |

**Document acceptance is not blanket rule acceptance.** The maintainer
acceptance record accepts these exact documents as the baseline and explicitly
preserves D-01 through D-06, while requiring proposed numeric limits and
unresolved items to retain their status. The documents themselves also retain
their classifications: R-08 says its open limits are
`RECOMMENDED_FOR_APPROVAL` (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:3,19-64`); R-09
front matter says `RECOMMENDED_FOR_APPROVAL`; and the Decision Package
distinguishes approved, recommended, unresolved, evidence-blocked, and derived
items (`docs/specs/SPEC-SERIALIZED-CODE.md:1-10`;
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:59-112`).

| Classification | Meaning for this report |
|---|---|
| `MAINTAINER_APPROVED` | Accepted rule; do not weaken or reinterpret it. |
| `RECOMMENDED_FOR_APPROVAL` | Proposal only; do not implement it as a normative validity rule without a separate maintainer decision. |
| `UNRESOLVED` | No valid/invalid behavior is selected; do not invent one. |
| `DERIVED_BOUND` | A mathematical accounting relationship, not an independently approved numeric cap (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:63-70`). |
| Deferred | Out of current Phase 3 scope unless a separate decision changes the boundary. |

The approved D-01 through D-06 wording is in
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:18-27`: multiple independent Top-Level Units;
approved Local Slot/Runtime Scope architecture; required and trailing
constant-default optional parameters subject to the Profile 1.0 subset;
coordinated CONS/SYMB/FUNC/CODE formats; exactly 16 MiB complete CODE; and
the specified binary consistency decisions. Acceptance of those decisions
does not silently approve additional record layouts, limits, or runtime
semantics.

## 3. Rule-classification audit

### 3.1 Accepted authority versus R-08/R-09 candidates

| Area | Classification | Implementation consequence |
|---|---|---|
| SPB outer header, directory, accepted section inventory/order, container bounds, unknown mandatory/optional handling | ADR-001 authority (`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-118,177-183`); canonical constant-pool wire spelling is `CONS` per the accepted baseline | A container parser can be deterministic from ADR-001. Unknown-optional placement/sorting is not specified there. |
| Opcode identifiers, operands, Function entry stack height, branch offsets and Function fallthrough | Accepted ADR-013 (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:34-74,118-133`) | Keep these unchanged. Unit-root and Unit-end behavior are not supplied by ADR-013. |
| Complete CODE Section maximum | `MAINTAINER_APPROVED`, D-05 (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:7-13,19-25`) | Enforce exactly 16 MiB; do not infer other caps from it. |
| R-08 proposed numeric limits | `RECOMMENDED_FOR_APPROVAL` (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:27-64`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:33-35`) | Values affect which packages are valid if enforced; approval and benchmark evidence are needed before treating them as Profile 1.0 rejection thresholds. |
| R-08 worklist accounting and memory categories | Explicit accounting model; work relationships are `DERIVED_BOUND` in the Decision Package (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:95-188`; `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:35,161-195`) | Implement the stated unique-state/one-insertion/one-processing accounting if this verifier model is used. It is not a two-million fixed cap. |
| R-09 CONS/SYMB/FUNC/CODE wire layouts | Candidate formats; CONS/SYMB canonical format and FUNC layout are explicitly `RECOMMENDED_FOR_APPROVAL` (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:37-38`) | Their presence in Revision 1.8 does not make the candidate record layouts accepted wire rules. |
| R-09 feature/Section rules and cross-section relationships | Specified in the candidate profile (`docs/specs/SPEC-SERIALIZED-CODE.md:588-623,755-770,837-842`); D-04 and D-06 approve coordination and listed binary consistency, not every candidate field | Confirm rule status at approval time. Do not treat ADR-001’s general “when used” phrase as permission for unsupported Profile 1.0 Sections. |
| R-09 recommended/unresolved details | Keep the exact labels in the tables below (`docs/specs/SPEC-SERIALIZED-CODE.md:113-125,196-294,406-472,493-496,645-712,787-835`) | Do not promote by implication from the accepted document baseline. |

### 3.2 Does an open rule block deterministic implementation?

“Deterministic parsing” below means applying one fixed wire grammar; “profile
conformance” means deciding whether an input is valid under an approved
Profile 1.0 contract.

| Component | Can the accepted material alone define a deterministic implementation? | Remaining decision effect |
|---|---|---|
| Container parsing | Mostly yes, using ADR-001. | Unknown-optional placement/sorting is unspecified. The existing extra restriction must not be attributed to ADR-001; maintainers must choose whether to remove it or separately approve a rule. |
| CONS serialization/parsing | Not as an approved interoperable payload format. | R-09 supplies a detailed candidate, but its canonical format and several float/value policies remain recommended or unresolved. Zero-record versus zero-length behavior is also only the proposed payload schema. |
| SYMB serialization/parsing | Not as an approved interoperable payload format. | Candidate record ordering and identity encoding are specified, but the format is recommended and non-ASCII identifier grammar is unresolved. |
| FUNC serialization/parsing | Not as an approved interoperable payload format. | Candidate table order, offsets, and counts are detailed, but FUNC layout is recommended; parameter-domain, 256 cap, and duplicate-descriptor status remain separate decisions. |
| CODE serialization/parsing | Not completely. | Candidate layout and cross-section invariants are detailed, but the layout is not approved; minimum Unit count and other Unit semantics remain unresolved. |
| Static bytecode verification | Not for all candidate Unit streams. | Function rules from ADR-013 are available. Unit initial stack height, Unit end behavior, and RETURN/THROW scope/terminal requirements remain open. |

The accepted outer limits (256 MiB package and 128 MiB Section;
`docs/architecture/ADR/ADR-001-SPB-HEADER.md:100-118`) bound raw container
bytes. They do not select an unapproved per-pool, per-stream, instruction, or
PHP-memory budget.

## 4. Serialized-format decision table

R-09’s exact candidate sections are in
`docs/specs/SPEC-SERIALIZED-CODE.md:31-624`; the Decision Package’s status inventory is
at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:29-46,73-108,229-295`.

| Decision | Current status and candidate rule | Why a decision is needed |
|---|---|---|
| CONS canonical layout | `RECOMMENDED_FOR_APPROVAL`. Candidate: `SPPCONS1`, 32-byte header, 8-byte record headers, typed payloads, exact section length (`docs/specs/SPEC-SERIALIZED-CODE.md:31-106,137-147`). | Required for an interoperable CONS reader/writer. |
| Empty CONS | Candidate permits `recordCount=0` with a 32-byte header and zero record-area length; a zero-length outer payload is invalid (`docs/specs/SPEC-SERIALIZED-CODE.md:49-58`). Decision Package calls this permitted by the **proposed** schema (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:274-277`). | Maintainer must approve the empty-pool representation; do not interpret an empty outer Section as an empty pool. |
| CONS byte accounting | Payload bytes exclude record headers and the 32-byte Section header; record-area bytes include 8-byte headers plus payload; complete Section includes its 32-byte header (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:66-93`). | The accounting distinction is explicit in the candidate; numeric aggregate limits remain proposed. |
| Constant types/order | Candidate types are null, bool, int64, float64 and raw PHP string; records are sorted by type then raw payload and duplicate type/value records reject (`docs/specs/SPEC-SERIALIZED-CODE.md:79-106,137-147`). | These are part of the unapproved canonical CONS format. |
| Float finite / positive zero / negative zero | Each is `RECOMMENDED_FOR_APPROVAL`; binary64 encoding and canonical signed-zero bytes are proposed (`docs/specs/SPEC-SERIALIZED-CODE.md:113-125`). | Golden fixture outcomes cannot become accepted validity claims before approval. |
| Positive / negative infinity | Both `UNRESOLVED`; rejection is only a fixture recommendation (`docs/specs/SPEC-SERIALIZED-CODE.md:113-134`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:36,157-159,243-245`). | A maintainer must choose representation/acceptance; do not condition normative behavior on compiler output. |
| NaN | Rejection is `RECOMMENDED_FOR_APPROVAL`, not accepted (`docs/specs/SPEC-SERIALIZED-CODE.md:120-135`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:36,85`). | Do not promote the rejection simply because the candidate fixture says reject. |
| SYMB layout and empty pool | `RECOMMENDED_FOR_APPROVAL`; candidate uses a 32-byte header and permits `symbolCount=0`, while zero-length payload is not the schema (`docs/specs/SPEC-SERIALIZED-CODE.md:149-194`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:37,276-277`). | Needed to decide valid empty packages and interoperable SYMB bytes. |
| Function symbol canonicalization | Candidate lowercases ASCII A–Z, rejects stored uppercase ASCII, compares non-ASCII bytes exactly, and sorts canonical name bytes (`docs/specs/SPEC-SERIALIZED-CODE.md:196-223`). The overall CONS/SYMB format remains recommended; non-ASCII PHP identifier grammar is `UNRESOLVED`. | Approve the exact canonical identity rule and separately resolve the grammar boundary. |
| Variable symbol canonicalization | Candidate requires one leading `$`, byte-exact identity/order and valid UTF-8; non-ASCII identifier grammar is unresolved (`docs/specs/SPEC-SERIALIZED-CODE.md:240-268`). | Required for stable variable-symbol identity; no broader PHP grammar may be inferred. |
| Source path identity/order | Candidate uses package-relative slash-separated UTF-8 with no normalization and exact stored-byte sorting (`docs/specs/SPEC-SERIALIZED-CODE.md:269-294,515-520`). | Required for deterministic source identities and Unit IDs; not separately approved by D-01–D-06. |
| Namespace/import resolution | Source-context mappings are proposed; the Decision Package leaves namespace, fully qualified names, aliases/imports and non-ASCII mapping unresolved (`docs/specs/SPEC-SERIALIZED-CODE.md:224-239`; `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:45,100-108`). | Blocks a complete deterministic source-to-SYMB mapping and static Function-call lowering. |
| FUNC layout | `RECOMMENDED_FOR_APPROVAL`. Candidate is 32-byte header, descriptor table, parameter table, then Function Local Slot table; offsets are FUNC-relative. `P` and `S` are sums of descriptor counts; candidate equations are `32+40N`, then `+8P`, then `+4S` (`docs/specs/SPEC-SERIALIZED-CODE.md:296-348`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:38`). | The table ordering/equations are precise but not approved; a serializer/parser cannot claim this as normative wire format yet. |
| FUNC/CODE mapping | Candidate requires FUNC iff Function Streams exist, equal counts and one-to-one descriptor/stream mapping with matching owner/index (`docs/specs/SPEC-SERIALIZED-CODE.md:522-623`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:264-285`). D-04/D-06 remain the approved coordination and named invariants (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`). | Approve the candidate exact mapping independently of the broader Runtime registration contract. |
| Duplicate FUNC descriptor identity | `RECOMMENDED_FOR_APPROVAL` for structural rejection; **not** `UNRESOLVED` and not accepted. The narrow descriptor rule is separate from broader Function Registration (`docs/specs/SPEC-SERIALIZED-CODE.md:220-221,464-467,852`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:42,285-289`). | Decide the structural recommendation. Do not invent “allow unless a call is ambiguous” or infer runtime collision behavior. |
| Optional parameter defaults | D-03 accepts required and trailing constant-default optional parameters. Scalar/null-only CONS default references are a proposed Profile 1.0 subset, not a consequence of D-03; arrays and other PHP constant-expression defaults remain `UNRESOLVED` (`docs/specs/SPEC-SERIALIZED-CODE.md:406-435`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:24,39,154-156`). | Decide the supported value domain before complete default serialization. Do not add array encoding without a separate approved format. |
| Parameter and call arity caps | 256 parameters and 256 `argc` are `RECOMMENDED_FOR_APPROVAL`; static arity candidate is `minimumRequiredArity <= argc <= totalParameterCount` (`docs/specs/SPEC-SERIALIZED-CODE.md:432-434,698-712`; R-08 `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:27-32`). | Static descriptor arity can be checked; 256 must not be enforced as an approved cap before approval. |
| Minimum CODE Unit count | `UNRESOLVED`; the 32-byte header-only, zero-Unit payload is not declared valid or invalid (`docs/specs/SPEC-SERIALIZED-CODE.md:473-496`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:93-108,252-283`). | Affects acceptance of packages with no Units; maintainer must decide before final CODE conformance. |
| CODE layout and stream mapping | Candidate has a 32-byte header, Unit records, Function Stream records, Unit Slot tables, then code streams; offsets are CODE-relative and no gaps/trailing bytes are allowed (`docs/specs/SPEC-SERIALIZED-CODE.md:473-587`). | Layout is part of the unapproved serialized format; do not design alternate bytes for unresolved points. |
| Profile 1.0 Section inventory | ADR-001 establishes required outer sections, 5–32 count, and optional SMAP (`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85`). Candidate R-09 makes FUNC conditional on Function Streams and rejects CLAS/EXCP/IMPT for Profile 1.0 (`docs/specs/SPEC-SERIALIZED-CODE.md:588-623,837-842`). | Preserve ADR-001 general handling; explicitly approve the Profile 1.0 restrictions as part of the candidate schema. |
| Unknown optional Sections | ADR-001 allows unknown optional Sections to be skipped only after structural/signature-manifest checks; it does not set their placement/sorting (`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85,177-183`; R-09 `docs/specs/SPEC-SERIALIZED-CODE.md:614-620`). | Resolve the separate implementation conformance issue in §7; no placement rule is inferred here. |

## 5. Verifier-semantics decision table

The candidate verifier semantics are at
`docs/specs/SPEC-SERIALIZED-CODE.md:625-713,772-835`; R-08 worklist
accounting is at `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:95-243`;
approved Function behavior is in `docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md`.

| Decision | Current status | Implementation implication |
|---|---|---|
| Function initial stack | ADR-013 establishes Function entry height zero (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:131-133`). | Accepted verifier rule; preserve. |
| Unit initial stack | Zero is a R-09 recommendation; ADR-013 does not establish it (`docs/specs/SPEC-SERIALIZED-CODE.md:670-684`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:93-108,161-195`). | Unit underflow/height validity is not fully deterministic until approved. |
| Unit fallthrough/end | `UNRESOLVED`: normal termination, implicit HALT or empty/declaration-only-only behavior remains open (`docs/specs/SPEC-SERIALIZED-CODE.md:643,691-696,787-824`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:43,143-150`). | A verifier cannot classify reachable end-of-Unit fallthrough as valid/invalid without a decision. |
| Function fallthrough | ADR-013 rejects reachable fallthrough beyond Function code (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:118-129`). | Accepted Function rule; do not extend it to Units. |
| HALT | Unit-only under ADR-013; no successor. Whether unrelated stack values may remain is unresolved (`docs/specs/SPEC-SERIALIZED-CODE.md:645-669`). | Preserve Unit-only ownership; obtain a terminal leftover-stack decision. |
| RETURN ownership | `UNRESOLVED`; operand flag effects are defined, but Unit/Function owner and exact pre-terminal stack height/leftovers are not (`docs/specs/SPEC-SERIALIZED-CODE.md:645-669`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:44,203-226`). | Cannot finalize terminal acceptance without a maintainer decision. |
| THROW ownership | `UNRESOLVED`; stack effect is 1-to-terminal; the candidate introduces no static Throwable type system and separates Runtime type validation (`docs/specs/SPEC-SERIALIZED-CODE.md:645-669`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:203-226`). | Decide permitted owners and stack preconditions; keep Runtime type checks distinct. |
| Static versus Runtime Throwable validation | Candidate says static stack-height only, no static Throwable type system; Runtime Throwable-type validation is separate (`docs/specs/SPEC-SERIALIZED-CODE.md:658-665`). | Treat as a candidate boundary; no Phase 4 Runtime implementation or type semantics are authorized here. |
| Entry Selection | `UNRESOLVED`: no eligible Unit, multiple eligible Units, selecting a non-eligible Unit internally, and authorized selector (`docs/specs/SPEC-SERIALIZED-CODE.md:672-688,787-795`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:40,115-125`). | R-09 says verification covers all streams independently of Entry Selection. Thus it need not select a Unit to parse/verify, but Decision Package §16 currently lists the contract before serializer/parser implementation. Maintainer should decide whether the loader selector can be deferred. |
| Function Registration | `UNRESOLVED`: package-eager vs Unit-initialized, cross-Unit calls, conditional declarations, collisions/runtime effects, serialization-order effects (`docs/specs/SPEC-SERIALIZED-CODE.md:825-835`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:41,127-141`). | Runtime registration may be separable from structural parsing; cross-Unit static call validity is not. Decide the split explicitly. |
| Static Function Call resolution | Candidate requires exactly one valid descriptor/stream and arity range; 256 `argc` remains conditional on approval (`docs/specs/SPEC-SERIALIZED-CODE.md:698-712,735-753`). | Need a deterministic cross-Unit/reference rule before accepting or emitting such calls. |
| Dynamic callables / METHOD_CALL | Dynamic callable support is not included in the candidate Profile 1.0; METHOD_CALL is listed unsupported (`docs/specs/SPEC-SERIALIZED-CODE.md:837-842`; R-08 `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:117-188`). | Do not add dynamic callable support. Correct the existing verifier’s METHOD_CALL acceptance only after authorization and in line with the approved profile. |
| Worklist accounting | `acceptedStateCount <= I`; each accepted state inserted once; same-height duplicates not reinserted/reprocessed; successful processing equals accepted states; successor attempts at most `2I` (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:117-188`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:35,161-195`). | Follow the derived accounting model; do not substitute a fixed two-million insertion limit. |

The Decision Package’s §16 states Entry Selection and Function Registration
contracts are required before serializer/parser implementation
(`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:314-327`), while R-09 says
static verification is independent of Runtime Entry Selection
(`docs/specs/SPEC-SERIALIZED-CODE.md:670-688`).
That is a scope/dependency clarification for the maintainer, not a decision
this report makes.

## 6. Resource-limit decision table

R-08’s current proposal values are in
`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:19-64,245-274`. Every numeric proposal below
remains unapproved. “Benchmark” means evidence is required before promotion
under R-08 §10; it does not mean evidence exists. R-08 benchmark workloads are
listed at `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:299-311`.

| Limit | Current value/status | Benchmark evidence? | Deterministic / production effect |
|---|---|---|---|
| Unit count | 4,096; proposed | Yes, as part of the static-budget review; worst-case Units listed. | Parser can read count from bounded CODE, but rejecting above 4,096 would change validity. Outer bounds do not establish this cap. |
| Function count | 4,096; proposed | Yes; worst-case Functions listed. | Same: exact profile rejection threshold awaits approval. |
| Unit Local Slots per Unit | 4,096; proposed | Yes; benchmark worst-case aggregate slots, not a separate per-Unit workload. | A cap affects valid CODE; parser structure can be checked independently. |
| Function Local Slots per Function | 4,096; proposed | Yes; aggregate-slot workload is listed. | Cap affects valid FUNC/CODE; not an approved acceptance boundary. |
| Aggregate Local Slots | 262,144; proposed | Yes; explicitly listed as a benchmark workload. | Needed to enforce this proposed profile cap; operational memory cost needs evidence. |
| Parameters per Function | 256; `RECOMMENDED_FOR_APPROVAL` | R-08 requires benchmark evidence before promoting numeric limits; no dedicated parameter benchmark is listed. | `argc`/descriptor consistency can be checked without it; whether 257 is invalid remains undecided. |
| Aggregate parameter records | 65,536; proposed | Yes for the budget review; no separate aggregate-parameter workload is listed. | Cap affects FUNC acceptance; table bounds and arithmetic still must be checked regardless. |
| Constant count | 65,536; proposed | Yes for the budget review; no specific constant-count workload is listed. | Cap affects CONS acceptance; R-08 states the minimum header-record area is 524,288 bytes at this count. |
| Aggregate constant payload bytes | 16 MiB; proposed | Yes for the budget review; no dedicated CONS payload benchmark is listed. | Candidate limit counts payload only, not record headers or Section header. |
| Maximum individual string payload | 1 MiB; proposed | Yes for the budget review; no individual-string benchmark is listed. | Cap affects CONS acceptance; strings remain raw bytes under candidate R-09. |
| Symbol count | 65,536; proposed | Yes for the budget review; no specific symbol-count workload is listed. | Cap affects SYMB acceptance. |
| Maximum symbol name | 255 bytes; proposed | Yes for the budget review; no dedicated name-size workload is listed. | Cap affects SYMB acceptance and identity validity. |
| Aggregate symbol record-area bytes | 8 MiB; proposed | Yes for the budget review; no dedicated symbol-area workload is listed. | Candidate aggregate includes 8-byte record headers plus names, excludes the 32-byte header. |
| Unit code bytes | 1 MiB per Unit; proposed | Yes for the budget review; Unit/Function and instruction workloads are listed, not a separate stream-size run. | Cap affects CODE acceptance; complete CODE max remains a separate approved cap. |
| Function code bytes | 1 MiB per Function; proposed | Yes for the budget review; no separate stream-size run is listed. | Cap affects CODE acceptance. |
| Instructions per Unit | 262,144; proposed | Yes; per-owner instruction workload is listed. | Cap affects verifier acceptance; not approved. |
| Instructions per Function | 262,144; proposed | Yes; per-owner instruction workload is listed. | Cap affects verifier acceptance; not approved. |
| Instructions per package (`I`) | 1,000,000; proposed | Yes; explicitly listed as a benchmark workload. | Determines proposed bound `acceptedStateCount <= I`; 1,000,000 is not approved. |
| Branch-target uses per package | 262,144; proposed | Yes; explicitly listed as a benchmark workload. | Cap affects acceptance; count each JUMP/JUMP_IF_FALSE operand, not unique targets. |
| Static operand-stack depth | 1,024; proposed | Yes for the verifier budget; no separate maximum-depth run is listed. | Cap affects validity. The memory model means one scalar height per state, not 1,024 integers per state. |
| Unique accepted states | `<= I`; derived, not a fixed independent cap | Benchmark accepted-state coverage at the proposed `I` workload. | Mathematical verifier bound, conditional on one accepted state per opcode-start boundary and the proposed instruction budget. |
| Worklist insertions | Equal accepted states; `DERIVED_BOUND`, no fixed cap | Benchmark insertion workload derived from `I`. | Algorithmic accounting invariant, not a proposed “2 million” threshold. |
| Successor-edge attempts | `<= 2I`; `DERIVED_BOUND` | Benchmark branch/worklist workload derived from `I`. | Derived from the candidate Profile 1.0 maximum of two successors per instruction. |
| Successful processing steps | Equal accepted states; `DERIVED_BOUND` | Benchmark processing workload derived from `I`. | Every accepted state is processed exactly once; failed verification may process fewer. |
| Complete CODE Section | Exactly 16 MiB; `MAINTAINER_APPROVED`, D-05 | Not required to approve this already accepted limit; benchmark verifier behavior at meaningful workloads without reopening D-05. | Enforce this exact complete-section maximum. |
| Complete package / individual Section | 256 MiB / 128 MiB; accepted ADR-001 bounds | Not a new R-08 limit approval. | Keep separate from smaller proposed payload, record-area and verifier budgets. |

Byte-accounting distinctions are explicit: CONS aggregate payload counts only
payload bytes; CONS record area counts 8-byte headers plus payload; complete
CONS Section includes its 32-byte header. The minimum record area for 65,536
zero-payload null records is 524,288 bytes. SYMB’s proposed 8 MiB aggregate is
record-area bytes, with its Section header separate
(`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:39-93`). Do not combine these budgets or
substitute the 128 MiB/256 MiB container caps for proposed R-08 limits.

R-08 requires PHP 8.0–8.5 64-bit measurements of elapsed time, peak memory and
validation work for one million linear instructions, 262,144 branch targets,
one million boundaries/derived states, worst-case Unit/Function counts, and
262,144 aggregate Local Slots (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:299-311`).
No such bytecode-verifier benchmark evidence was found in the current-HEAD
workflows. Custom Ed25519 validator benchmarks are not R-08 evidence.

## 7. Implementation defect inventory

These are observations only; no implementation changes are authorized.

| Area | Current repository evidence | Required correction after authorization |
|---|---|---|
| R-02: unknown optional Section ordering | `packages/compiler/src/Spp/Package/SpbContainer.php:71-151` recognizes known Sections, requires recognized Sections before unknown optionals, and sorts unknown types. `packages/compiler/tests/SpbContainerTest.php:95-127,250-268` tests that behavior. The cited draft states it is “Not approved” (`docs/specs/SPEC-SPB-CONTAINER.md:1-7`) and defines the rule at `docs/specs/SPEC-SPB-CONTAINER.md:217-252`, while ADR-001 defines recognized ordering and unknown optional skip validation without this placement rule (`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85,177-183`). | Preserve ADR-001 checks (unknown critical rejection; optional payload may be skipped only after structural and signing-manifest checks). Do not attribute unknown placement/sorting to ADR-001. Remove the extra rejection or obtain a separate maintainer-approved rule; do not modify code before authorization. |
| R-08: duplicate worklist insertion | `packages/compiler/src/Spp/Compiler/Bytecode/BytecodeVerifier.php:202-239` pushes successors unconditionally and checks `$heights` only after `array_pop` at `packages/compiler/src/Spp/Compiler/Bytecode/BytecodeVerifier.php:204-211`. Thus duplicate same-height states can be queued, then skipped on dequeue; this does not meet the R-08 insertion equality. | Mark a state accepted before inserting it; insert only a previously unseen state; reject a differing height at an already accepted boundary; process each accepted state exactly once, with accounting matching R-08 `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:117-188`. |
| R-08/R-09: `METHOD_CALL` | `packages/compiler/src/Spp/Compiler/Bytecode/BytecodeVerifier.php:268-294` resolves and validates method descriptors and calls `validateCallArity`; `packages/compiler/tests/BytecodeTest.php:420-434` exercises method-index resolution. Candidate R-08 excludes METHOD_CALL from the accepted CFG (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:152-188`); R-09 lists it unsupported (`docs/specs/SPEC-SERIALIZED-CODE.md:625-643,837-842`). | After authorization, reject the opcode before CFG verification for the accepted Profile 1.0 contract. Do not add dynamic-call behavior. |
| R-08: Unit-stream verifier | Current `packages/compiler/src/Spp/Compiler/Bytecode/BytecodeVerifier.php` validates in-memory Function objects; no serialized Unit-stream surface or Unit-root verification was found. R-09 requires independent verification of every non-empty Unit and Function stream, but Unit initial height and end behavior remain open (`docs/specs/SPEC-SERIALIZED-CODE.md:670-696`). | First obtain decisions for Unit initial height/fallthrough/terminal behavior; then implement Unit verification without inferring entry selection or end-of-stream semantics. |
| R-08: opcode/resource coverage | `packages/compiler/tests/BytecodeTest.php:26-563` has useful but incomplete cases (ULEB, branches, stack joins, selected references and arity); it does not test each opcode’s applicable malformed forms or proposed limits. | After rule approval, add the complete opcode/operand/reference/stack/worklist matrix; do not implement unapproved numeric caps. |
| R-09: serialized formats | Search of `packages/` and `tests/` at the reviewed HEAD found no `SPPCONS1`, `SPPSYMB1`, `SPPFUNC1`, or `SPBCODE1` payload implementation. Existing bytecode is in-memory. | Implement only maintainer-approved wire layouts; no alternate behavior for unresolved fields. |
| R-09: canonical serialization/parsing | No CONS/SYMB/FUNC/CODE section serializer or payload parser was found. `SpbBuilder`/`PackageReader` handle outer container bytes but section payloads in tests are opaque placeholder bytes (`packages/compiler/tests/SpbPackageApiTest.php:19-44,85-118`). | Add payload-specific parse/serialize components only after layout approval; require exact lengths, byte ordering and canonical encodings selected by the maintainer. |
| R-09: cross-section semantics | No implementation validates FUNC/CODE one-to-one mapping, CONS/SYMB references, owner Unit, parameter-to-slot mapping, or Profile 1.0 conditional Section rules together. Candidate rules are at `docs/specs/SPEC-SERIALIZED-CODE.md:588-623,714-770`. | Implement the approved forward and cross-reference validation after signature verification; reject unsupported Profile 1.0 Sections as approved. |
| R-09: fixtures and malformed payload matrix | No serialized-code golden or malformed payload fixtures exist. | Create independent, deterministic golden fixtures and malformed signed/unsigned cases, respecting unresolved decisions and signature-before-semantic-validation ordering. |

## 8. Evidence and compatibility matrix

### 8.1 Requirement evidence gaps

| Requirement | Evidence located | Still required |
|---|---|---|
| R-01 | Baseline reports and `docs/reports/phase3-r01/tracked-file-sha256.txt`. | Reconcile conflicting initial untracked inventories and 67/145 vs. 77/158 Composer results (§9.4). |
| R-02 | `SpbContainerTest` covers counts, high U64, overlap, trailing bytes, unknown ordering and SIGN algorithm (`packages/compiler/tests/SpbContainerTest.php:14-268`). | Accepted-authority correction for extra unknown ordering; independent directory truncation, isolated padding/range fixtures, complete unknown critical/optional behavior, bounded fuzz evidence. |
| R-03 | `SpbMetaTest` covers 148-byte fixture, wrong length/reserved, invalid source revision and duplicate unknown noncritical tags (`packages/compiler/tests/SpbMetaTest.php:14-104`). | Full required known/unknown sorted/duplicate, field ranges, UUID, versions, features, trailing/truncation matrix and independent fixture reproduction. |
| R-04 | `testCanonicalCbmMatchesDeclaredDigestAndBuildId` and invalid source-revision test (`packages/compiler/tests/SpbMetaTest.php:39-88`). | Full field/path/count/tool validation matrix, inventory reproducibility/tampering evidence and independent oracle output. |
| R-05 | `NativeSodiumPreflight` and native-origin/RFC tests; `tests/native-sodium/NativeSodiumEvidenceTest.php:19-39,141-228`. | Execute no-extension, partial/full userland-shim and missing-constant/function paths. `testUserlandSodiumCompatibilityShimsDoNotBecomeNativeExtension` skips if `php -n` still loads Sodium (`tests/native-sodium/NativeSodiumEvidenceTest.php:324-382`). |
| R-06 | `PackageSignatureVerifier` flow and `testCompleteSignedPackageVerifiesAndRejectsTranscriptTampering` (`packages/compiler/src/Spp/Package/PackageSignatureVerifier.php:18-56`; `packages/compiler/tests/SpbPackageApiTest.php:85-131`). | Actual package-level wrong-public-key, unsupported algorithm/envelope length, unknown optional and max-Section cases; capture rejection layer for each. |
| R-07 | `CanonicalSigningTest` golden transcript and `SpbPackageApiTest` selected tampering (`packages/compiler/tests/CanonicalSigningTest.php:14-62`; `packages/compiler/tests/SpbPackageApiTest.php:85-184`). | Independent mutation for each signed/structural field; isolate padding, range, alignment, truncation, U64, overlap and trailing-data rejection. |
| R-08 | In-memory tests at `packages/compiler/tests/BytecodeTest.php:26-563`; verifier source at `packages/compiler/src/Spp/Compiler/Bytecode/BytecodeVerifier.php:202-308`. | Correct queue insertion and METHOD_CALL behavior after authorization; Unit streams, all applicable malformed opcode forms, approved limits and R-08 benchmarks. |
| R-09 | Accepted candidate specification only; no serialized section code or fixtures found. | Serializer/parser, cross-section validation, signature-order integration and malformed-payload/golden fixtures after decisions and authorization. |
| R-10 | Reader/Inspector/verifier APIs and `packages/compiler/tests/SpbPackageApiTest.php:19-83`. | Required wrong-public-key API test and full trust-boundary audit. Existing signature verification is a boolean, not publisher trust; no Trust Ring is authorized here. |
| R-11 | Current exact-HEAD CI runs below cover compiler, Native Sodium and custom validator, not the complete Phase 3/serialized-code matrix. | All required package, verifier, Phase 3, META/CBM and Native Sodium suites, six versions, no skipped package/crypto evidence, exact SHA and artifacts. |
| R-12 | Historical `docs/reports/PHASE-3-R12-FINAL-REGRESSION.md` is at `f66e4c0…`; it records pre-acceptance evidence. | New full exact-HEAD regression and final audit after all decisions, implementation authorization, changes and required tests. |

### 8.2 Actual exact-HEAD CI results

Current GitHub Actions results inspected at exact HEAD
`631b5d584ec0eac50d8da0e2bb9067bfb5a40af1`:

| Workflow/run | Actual results | Scope/limitation |
|---|---|---|
| [Compiler Compatibility `47883641637`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47883641637) | PHP 8.0, 8.1, 8.2, 8.3, 8.4 and 8.5 completed successfully; each `composer test` result was 79 tests / 160 assertions. 64-bit assertion and CLI environment are recorded in `.github/workflows/compiler-compatibility.yml:10-34`. | Compiler/package test suite only; not serialized R-09 or separate `tests/phase3` matrix. |
| [Native Sodium Evidence `47883642041`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47883642041) | All six PHP versions completed successfully; each Native Sodium suite reports 13 tests / 282 assertions / 1 skipped. Workflow and environment checks: `.github/workflows/native-sodium-evidence.yml:11-40`. | The skipped test is no-Sodium subprocess evidence; no absence result was executed. |
| [Custom Ed25519 Compatibility `47883642072`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47883642072) | All six PHP versions completed successfully; each reports 12 tests / 1,148 assertions; 64-bit CLI checks are recorded in `.github/workflows/custom-ed25519-compatibility.yml:12-31,77-92`. | Isolated public-key validator evidence; not serialized bytecode or Runtime Trust Ring integration. |

The separate `tests/phase3/KeyRotationSpecificationTest.php` contains ADR-004
specification-contract checks, not Phase 3 package/bytecode implementation
tests. The historical local run was PHP 8.5 CLI, 3 tests/18 assertions, at
`f66e4c0…` (`docs/reports/PHASE-3-R12-FINAL-REGRESSION.md:31-44`). No current
exact-HEAD run of that suite was found. All listed workflows are CLI; no
PHP-FPM, Apache, WordPress SAPI or Runtime tests were run. Runtime Platform
Preflight remains Phase 4.

## 9. Governance and documentation conflicts

| Conflict and references | Statements / authoritative source | Proposed documentation resolution; confirmation needed |
|---|---|---|
| Authorization: `docs/IMPLEMENTATION-STATUS.md:1-10` vs. `docs/architecture/PHASE-3-READINESS-REVIEW.md:1-7,97-105`. | Implementation Status says Phase 3 started after maintainer authorization; Readiness Review says not started or authorized and labels itself ready for authorization review. This task explicitly says authorization is NOT GRANTED. | Treat this task’s status as controlling for this assessment. Locate or record the exact authorization event before any future implementation; reconcile the two status documents only after maintainer confirmation. |
| Unknown-section authority: `docs/reports/PHASE-3-REMEDIATION-PLAN.md:180-201`; `docs/specs/SPEC-SPB-CONTAINER.md:1-7,217-252`; `docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85,177-183`; Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:252-295`. | The plan calls the unknown-optional placement/sorting rule approved and cites a draft that says “Not approved.” Decision Package §14 explicitly says no unknown-Section placement/ordering rule is added. ADR-001 does not specify that placement/sort. | Correct the plan’s authority statement and identify the current parser behavior as an implementation policy requiring removal or separate approval. Do not modify the plan or implementation in this task. Maintainer decision is needed if the extra rule is to remain. |
| `CONST` vs `CONS`: `docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85`; `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:252-263`; `docs/specs/SPEC-SERIALIZED-CODE.md:31-58`. | ADR-001’s prose says `CONST`, but its type field is four bytes. Accepted baseline resolves outer wire ID as `CONS` (`43 4F 4E 53`), payload magic `SPPCONS1`, opcode `CONST`. | Keep all three identities distinct. Track the ADR-001 prose correction as a separate maintainer-authorized editorial change; do not change ADR-001 here. The unresolved wording poses external interoperability risk, not authority to change wire bytes. |
| R-01 inventory: `docs/reports/PHASE-3-R01-BASELINE.md:20-37` vs. `docs/reports/PHASE-3-R01-BASELINE-EVIDENCE.md:28-60`. | Baseline report says initially only `docs/reports/` was untracked and other paths appeared during R-01; evidence report’s untracked inventory includes container/package source, tests, task files and `SPEC-SPB-CONTAINER.md`. | Reconcile the raw captured status/inventory outputs and timestamp each baseline snapshot. Do not select one narrative without evidence. |
| R-01 test totals: `docs/reports/PHASE-3-R01-BASELINE.md:42-50` vs. `docs/reports/PHASE-3-R01-BASELINE-EVIDENCE.md:81-90`. | Same baseline SHA is associated with Composer 77/158 in one report and 67/145 in the other. | Identify the exact command output/source state for each result and correct or distinguish the record after maintainer review. |
| R-09 status label: `docs/specs/SPEC-SERIALIZED-CODE.md:1-10` vs. the supplied maintainer acceptance record. | The acceptance record accepts Revision 1.8 as the baseline, while R-09 front matter still says “draft, not accepted.” The Decision Package still marks specific layouts recommended. | Clarify document-level baseline acceptance separately from rule-level recommendations; do not use the front matter ambiguity to promote any rule. Maintainer confirmation is needed before changing the accepted document. |
| Stale Phase 3 plan semantics: `docs/reports/PHASE-3-REMEDIATION-PLAN.md:464-496`; current D-03 `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:24`; R-09 `docs/specs/SPEC-SERIALIZED-CODE.md:406-435,837-842`. | The plan still prescribes fixed call arity “until” optional semantics are approved and discusses executable METHOD_CALL; D-03 now approves trailing constant-default optional parameters, while the R-09 Profile 1.0 candidate rejects METHOD_CALL. | Reconcile the plan to the accepted baseline while retaining proposed default-domain and method-support classifications. No edits are authorized here. |
| Earlier R-08/R-09 revision references. | A repository search for direct references to R-08 1.6, R-09 1.7 or Decision Package 3.6 as current target revisions found no stale active cross-reference. Historical revision-history entries are expected. The Dec-06 final audit and R-12 evidence point at `f66e4c0…` and predate the accepted baseline (`docs/reports/PHASE-3-FINAL-REMEDIATION-AUDIT.md:1-18`; `docs/reports/PHASE-3-R12-FINAL-REGRESSION.md:1-26`). | Retain historical reports; label them historical when cited for current readiness. Do not rewrite history. |

## 10. Decisions required before Phase 3 implementation

This is a granular decision list, not a request for blanket approval.

1. **Authority and scope:** Confirm the authorization record and resolve the
   conflicting Phase 3 status statements. Decide whether unknown-optional
   placement/sorting will be removed from the parser or approved in a separate
   accepted specification/ADR.
2. **Wire formats:** Approve or revise the candidate CONS, SYMB, FUNC and CODE
   layouts individually, including empty-pool representations, exact table
   order/offset/length rules, source identity ordering, Section-presence
   conditions, and FUNC/CODE one-to-one mapping.
3. **Validity details:** Decide float handling (especially both infinities and
   NaN), supported optional-default value domain, minimum CODE Unit count,
   Unit stream emptiness/fallthrough, Unit initial stack, RETURN/THROW owner
   and terminal stack rules, and the static call-linking rules needed for
   cross-Unit references.
4. **Symbol and Function identity:** Decide the exact PHP function/variable
   identifier grammar, namespace/import resolution, non-ASCII handling, source
   path identity/byte ordering, and the narrow duplicate FUNC descriptor
   recommendation. Keep that duplicate-descriptor decision separate from
   broader Function Registration semantics.
5. **Resource policy:** Review benchmark evidence and make separate decisions
   for each recommended numeric cap, including 256 parameters/argc. Preserve
   the already accepted 16 MiB CODE maximum. Do not approve limits by silence
   or by benchmark results alone.
6. **Runtime scope split:** Decide which Entry Selection and Function
   Registration items must block serialized parser/static verifier work and
   which are explicitly deferred to the loader/Runtime. The current Decision
   Package lists them before serializer/parser implementation; this report
   does not remove that gate.

Until these decisions are recorded, implementations may not claim complete
Profile 1.0 conformance for behavior whose accepted/rejected status remains
undecided.

## 11. Work that can legitimately be deferred

The Decision Package identifies the following as deferred/unresolved until
Runtime implementation (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:48-57`):

- Runtime execution-step limits.
- Call-frame and recursion limits.
- Dynamic allocation and string/array growth.
- Runtime memory limits.
- Native-call limits pending Trust Ring/Native Bridge contract.
- Runtime Scope execution mechanics.
- Customer PHP-FPM/Apache/WordPress Platform Preflight and actual customer-SAPI
  verification (Phase 4; explicitly excluded from Phase 3 in
  `docs/reports/PHASE-3-REMEDIATION-PLAN.md:258-274,569`).
- Trust Ring integration, publisher trust, and custom public-key validator
  admission/use; signature validity must remain distinct from key trust.
- Dynamic callable support; do not infer or implement it in Profile 1.0.

R-09’s static verifier is specified to process all Units independently of
Runtime Entry Selection (`docs/specs/SPEC-SERIALIZED-CODE.md:670-688`). This supports
deferring the act of selecting/executing an entry Unit, but does not by itself
resolve the Decision Package’s pre-serializer Entry Selection gate or
cross-Unit Function Registration questions.

## 12. Proposed ordered execution plan

The sequence below is a recommendation for maintainer consideration, not an
approved plan:

1. Reconcile governance/status records and identify accepted sources of
   authority; correct the remediation plan’s citation to the unapproved
   container draft.
2. Obtain specific maintainer decisions on the candidate CONS/SYMB/FUNC/CODE
   layouts and required cross-section invariants.
3. Resolve verifier-validity decisions: Unit root/fallthrough, terminal
   ownership/stack rules, Function-call identity/arity, duplicate FUNC
   descriptor status, and the Profile 1.0 METHOD_CALL rejection.
4. Obtain and review the R-08 benchmark suite and results; approve or reject
   each proposed resource cap individually. Preserve D-05 unchanged.
5. Settle the container unknown-optional ordering policy without treating
   `SPEC-SPB-CONTAINER.md` as accepted authority.
6. Only after a **separate explicit Phase 3 implementation authorization**,
   correct the listed implementation defects and implement only approved
   serialized formats and semantics.
7. Build independent golden fixtures and malformed-input, cross-reference,
   signature-tampering and verifier matrices; demonstrate semantic CODE
   validation occurs only after package signature success.
8. Run the full required PHP 8.0–8.5 64-bit exact-HEAD matrix, capture
   environment/artifact/test counts, and resolve the no-Sodium skipped case.
9. Request a new Phase 3 final acceptance audit with exact source SHA and
   reproducible evidence.

No step after item 5 was executed. Items 6–9 require future authorization
where applicable.

## 13. Authorization boundary

This report is analysis and documentation only. It grants no Phase 3
implementation authorization and no Phase 4 authorization. D-01 through D-06
remain unchanged. No proposal or unresolved item in R-08/R-09 is promoted by
this report. No PHP source, specification, ADR, existing report, test, fixture,
workflow, Runtime, VM, builder, reader, serializer, parser, decoder or verifier
was modified.
