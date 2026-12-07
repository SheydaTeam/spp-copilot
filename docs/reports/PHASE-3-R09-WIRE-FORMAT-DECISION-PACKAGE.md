# Phase 3 R-09 Canonical Wire Format Decision Package

- **Status:** `READY_FOR_MAINTAINER_REVIEW`
- **Project status:** `PHASE_3_BLOCKED`
- **Document revision:** 1.4
- **Prepared:** 2026-12-07
- **Repository snapshot reviewed:** `aa9be4c19b9de3a889ae4c8ff876b1ffe3b632a6`
- **Phase 3 implementation authorization:** NOT GRANTED
- **Phase 4 authorization:** NOT GRANTED
- **Individually answerable decisions:** 44

This package separates accepted requirements from candidate wire rules and
unresolved semantics. Recommendations below are not decisions. R-09 Revision
1.8 is used as the maintainer-accepted document baseline, but its own rule
classifications remain in force; the R-09 layouts are candidate text, not
accepted normative format rules.

## 1. Executive summary

D-01 through D-06 remain `MAINTAINER_APPROVED`. They preserve multiple
independent Top-Level Units, owner-local Slots and Runtime Scope architecture,
the approved optional-parameter architecture, coordinated CONS/SYMB/FUNC/CODE
formats, the maximum complete CODE Section size of 16 MiB, and the listed binary
consistency invariants. They do **not** approve every field encoding,
canonical ordering rule, proposed limit, or verifier semantic in R-09.

The immediate wire-format gates are approval or replacement of the candidate
CONS, SYMB, FUNC, and CODE layouts; empty-pool representations; canonical
constant and symbol ordering; table/stream offsets and exact lengths; and
cross-Section structural invariants. Static verification additionally needs
decisions on Unit root height/end behavior, terminal instruction ownership and
stack requirements, symbol/name resolution, and cross-Unit static calls.
Runtime Entry Selection and Function Registration timing are distinct: they
may be separable from structural parsing, but the maintainer must approve that
scope split rather than treating it as already decided.

**Recommended decision approach:** approve or revise discrete rules one at a
time, retain the accepted D-01–D-06 invariants, and leave all proposed R-08
numeric limits unapproved until their separate benchmark/approval gate is
completed. No card below grants implementation authorization.

## 2. Accepted baseline and source hierarchy

The accepted baseline hashes were independently recomputed at the repository
snapshot above:

| Document | Revision | SHA-256 | Result |
|---|---:|---|---|
| `docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md` | 1.7 | `63897afabccd7f3a6ff66b8dbe2a0b115ebc031f69c07d4f669b8c17f0219bfb` | Match |
| `docs/specs/SPEC-SERIALIZED-CODE.md` | 1.8 | `b479ce3a1d41097bbe98a19cea4e564c52f1fa2af0f0ec26a813f61fb34a9923` | Match |
| `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md` | 3.7 | `32ba3110ef98d50747fc14893f0dbb56118784fad8edfc9ce39dd8da64453e0a` | Match |

### Classification and authority

| Classification | Meaning here |
|---|---|
| `MAINTAINER_APPROVED` | Explicitly accepted by D-01–D-06 or an applicable accepted ADR. Preserve without reinterpretation. |
| `RECOMMENDED_FOR_APPROVAL` | A proposal in R-09/R-08 or the Decision Package; not a validity rule until separately approved. |
| `UNRESOLVED` | Competing or incomplete semantics; do not infer valid/invalid behavior. |
| `DERIVED_BOUND` | A consequence of explicit counts/algorithm rules, not an independently approved cap. |
| `DEFERRED` | Runtime-only behavior proposed to remain outside serialized/static validation. The deferral itself needs maintainer confirmation where noted. |

**Source hierarchy:** ADR-001 governs outer-container bytes and handling;
ADR-002 governs the signing transcript and verification workflow; ADR-013
governs the accepted opcode and Function-verifier profile; ADR-014 governs
META, not the CONS/SYMB/FUNC/CODE payloads. The R-08/R-09 Decision Package
records approval status. R-09 Revision 1.8 supplies the candidate payload
rules to decide, not independent authority to promote those rules.

ADR-001's prose label `CONST` is not a five-byte Section identifier. The
accepted canonical identities are outer Section `CONS` (`43 4F 4E 53`),
payload magic `SPPCONS1`, and opcode `CONST`. Preserve this editorial
distinction; do not modify ADR-001 here.

**Accepted decisions that constrain this package:**

| Decision | Accepted constraint | What it does not decide |
|---|---|---|
| D-01 | A package may contain multiple independent Top-Level Units. | Entry selection or Unit execution order. |
| D-02 | Unit/Function Local Slots are owner-local and bind through Runtime Scope. | Runtime implementation mechanics. |
| D-03 | Required and trailing constant-default optional parameters are supported; variadic, reference, named, and unpacked arguments are not. | Which constant values are allowed as defaults in Profile 1.0. |
| D-04 | CONS, SYMB, FUNC, and CODE are coordinated formats. | Exact candidate field layouts or canonical encodings. |
| D-05 | Maximum complete CODE Section size is 16 MiB. | Any other R-08 numeric limit. |
| D-06 | “Binary consistency includes U32 CODE offsets, stream-relative branches, 4-byte Slot records, parameter-to-slot ordinal mapping, ownerUnitId, sourceSymbolIndex, and no unaccounted CODE gaps.” “D-06 also includes raw PHP string bytes and deterministic Unit IDs.” | The precise CODE-offset base; Slot payload type; no-padding/no-overlap/no-trailing rules; duplicate-metadata rule; exact table order and cursor equations. |

The accepted D-06 wording was checked directly at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`; its additional approved
inventory is at line 76. The exact-item classification is:

| Rule under review | Exact accepted/candidate evidence | Classification boundary |
|---|---|---|
| U32 CODE offsets | D-06 says “U32 CODE offsets” (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`) | U32 width for CODE offset fields is `MAINTAINER_APPROVED`; the offset base is not separately named there |
| CODE-relative offsets | Not stated with this exact base in D-06 | Candidate base remains `RECOMMENDED_FOR_APPROVAL` absent another accepted source |
| Stream-relative branches | D-06 says “stream-relative branches”; ADR-013 scopes branch offsets to the containing Function code stream (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`; `docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:39-43`) | Stream-relative basis is `MAINTAINER_APPROVED`; do not extend other Function verifier rules to Units by implication |
| No cross-stream branches | ADR-013 requires targets within the containing Function code stream and rejects branches outside code (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:39-43,118-129`); D-06 approves stream-relative branch offsets (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`) | Same-Function-stream confinement is `MAINTAINER_APPROVED`; no additional Unit CFG semantics are inferred |
| Four-byte Local Slot record | D-06 says “4-byte Slot records” (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`) | Record width is `MAINTAINER_APPROVED`; the SYMB category/index payload is not specified by that sentence |
| Parameter-to-slot ordinal mapping | D-06 says “parameter-to-slot ordinal mapping” (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`) | Mapping is `MAINTAINER_APPROVED` |
| `ownerUnitId`, `sourceSymbolIndex` | Both names appear in D-06 (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`) | These field/invariant identities are `MAINTAINER_APPROVED`; exact record layout and category rules are not implied |
| Raw PHP string bytes and deterministic Unit IDs | D-06 says “D-06 also includes raw PHP string bytes and deterministic Unit IDs” (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:76`) | Approved as listed; unrelated to the CODE table cursor rules |
| No unaccounted CODE gaps | D-06 says “no unaccounted CODE gaps” (`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`) | No unaccounted gaps are `MAINTAINER_APPROVED`; D-06 neither permits nor prohibits all padding |
| Padding/alignment inside Function bytecode | ADR-013 says “No implicit padding, alignment, or trailing bytes are permitted” for its Phase 2 bytecode artifact (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:89-92`) | `MAINTAINER_APPROVED` for that bytecode artifact only; does not approve the outer CODE Section padding policy |
| No duplicate metadata | Not named by D-06 at lines 27 or 76 | No duplicate-metadata rule is approved by D-06 |
| Disjoint Function code ranges | ADR-013 requires code ranges to be disjoint and contained in the Function code stream (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:98-100,126`) | `MAINTAINER_APPROVED` for Function code ranges only; does not approve global CODE-table overlap rules |
| No trailing bytes | ADR-013 prohibits trailing bytes in its Phase 2 bytecode artifact (`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:89-92`) | `MAINTAINER_APPROVED` within that artifact only; outer CODE Section trailing-byte rules remain candidate |
| Exact outer CODE table order and cursor equations | Not stated in D-06 or ADR-013; R-09 gives the candidate layout (`docs/specs/SPEC-SERIALIZED-CODE.md:473-587`) | `RECOMMENDED_FOR_APPROVAL` for the outer CODE Section |

These scopes are distinct from the SPB container layout. ADR-013 describes its
Phase 2 bytecode artifact as an in-memory/inspection representation and leaves
SPB section/container encoding to a later phase
(`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:89-92`). Its Function
stream confinement, no-padding rule, and disjoint Function code ranges do not
approve outer CODE table ordering, CODE-relative descriptor offsets, complete
Unit/Function Slot tables, or global CODE Section padding, overlap, and
trailing-byte rules.

References: accepted decisions and the separate status inventory are in
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:18-57,59-112`; accepted
outer/signing/bytecode authority is in
`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-118,177-183`,
`docs/architecture/ADR/ADR-002-CANONICAL-SIGNING.md:18-75`, and
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:34-74,118-133`.
META's independent accepted scope is
`docs/architecture/ADR/ADR-014-SPB-META-SCHEMA.md:1-35`.

## 3. Validation layers used in each decision

The cards distinguish five layers:

1. **Binary structural validity:** header/record framing, fixed values,
   bounds, arithmetic, exact payload length, and canonical byte representation.
2. **Canonical serialization:** one deterministic byte representation for a
   semantic value or table.
3. **Cross-Section structural consistency:** valid references, Section
   presence, owner/index agreement, and one-to-one mappings.
4. **Static semantic validity:** instruction decoding, symbol/call resolution,
   local indexes, control flow, and stack-height rules.
5. **Runtime behavior:** choosing/executing Units, declaration activation,
   registration timing, and dynamic execution semantics.

A parser may establish structural facts without deciding whether a source
name is a valid PHP identifier. A valid signature authenticates bytes; it
does not make the serialized program semantically valid or safe to execute.
Signature verification must precede semantic CODE validation
(`docs/specs/SPEC-SERIALIZED-CODE.md:1-10`;
`docs/architecture/ADR/ADR-002-CANONICAL-SIGNING.md:24-75`).

## 4. CONS decisions and proposed layout

Candidate authority/status references: R-09 CONS text at
`docs/specs/SPEC-SERIALIZED-CODE.md:31-147`; classifications at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:33-39,145-159`.

### 4.1 Header and record byte layout

All multibyte integers below are big-endian under the candidate common rules.
The header begins at CONS payload offset 0; record offsets are relative to the
start of their record. These exact details remain `RECOMMENDED_FOR_APPROVAL`
unless a row is explicitly identified as an accepted outer-container
constraint.

| Offset | Field | Width | Encoding / allowed value | Candidate validation | Status |
|---:|---|---:|---|---|---|
| 0 | Magic | 8 | ASCII `SPPCONS1` | Exact match | `RECOMMENDED_FOR_APPROVAL` |
| 8 | Schema major | 2 | U16BE, `1` | Reject other values | `RECOMMENDED_FOR_APPROVAL` |
| 10 | Schema minor | 2 | U16BE, `0` | Reject other values | `RECOMMENDED_FOR_APPROVAL` |
| 12 | Header size | 4 | U32BE, `32` | Exact match | `RECOMMENDED_FOR_APPROVAL` |
| 16 | Record count | 4 | U32BE | Must equal parsed record count; proposed max 65,536 | Layout: `RECOMMENDED_FOR_APPROVAL`; max: `RECOMMENDED_FOR_APPROVAL` |
| 20 | Record-area length | 4 | U32BE | Must equal exact bytes after header | `RECOMMENDED_FOR_APPROVAL` |
| 24 | Reserved | 8 | All zero | Reject nonzero | `RECOMMENDED_FOR_APPROVAL` |
| 32 | First record | Variable | Consecutive records, no padding | End must equal `32 + recordAreaLength` and outer Section length | `RECOMMENDED_FOR_APPROVAL` |

| Record-relative offset | Field | Width | Encoding / allowed value | Candidate validation | Status |
|---:|---|---:|---|---|---|
| 0 | Type ID | 1 | `0` null; `1` bool; `2` int64; `3` binary64; `4` raw PHP string | Unknown IDs reject | `RECOMMENDED_FOR_APPROVAL` |
| 1 | Reserved | 1 | Zero | Reject nonzero | `RECOMMENDED_FOR_APPROVAL` |
| 2 | Reserved | 2 | U16BE zero | Reject nonzero | `RECOMMENDED_FOR_APPROVAL` |
| 4 | Payload length | 4 | U32BE byte count | Must match type-specific length and available record bytes | `RECOMMENDED_FOR_APPROVAL` |
| 8 | Payload | Declared length | Type-specific bytes | Must remain within the declared record area | `RECOMMENDED_FOR_APPROVAL` |

The candidate exact-length equation is
`CONS_section_length = 32 + recordAreaLength`; each record consumes
`8 + payloadLength`. Checked addition and multiplication must precede slicing,
allocation, or integer conversion. Reject truncated headers/payloads, count
mismatch, record-area mismatch, type-length mismatch, trailing bytes, and any
record whose endpoint exceeds the Section. ADR-001's 128 MiB Section and
256 MiB package bounds are accepted outer limits, not CONS aggregate budgets
(`docs/architecture/ADR/ADR-001-SPB-HEADER.md:100-118`).

### 4.2 Value encodings and constant-pool expressiveness

| Type | Candidate bytes | Structural checks | Relationship to defaults |
|---|---|---|---|
| Null | Zero payload bytes | Length exactly zero | Candidate default domain permits null. |
| Boolean | One byte, `00` or `01` | Reject every other length/value | Candidate default domain permits bool. |
| Signed integer | Eight-byte signed two's-complement big-endian | Length exactly eight | Candidate default domain permits int64. |
| Float | Eight-byte IEEE-754 binary64 big-endian | Length exactly eight; float acceptance choices below | Candidate default domain includes float, subject to float decision. |
| Raw PHP string | Exactly the declared bytes | No UTF-8 validation or normalization; preserve NUL and arbitrary bytes | Candidate default domain permits strings; no requirement that all strings be valid source text. |

The candidate float outcomes are listed separately below; status is not
maintainer approval. Infinity remains unresolved, and the proposed rejection
must not be treated as selected. Byte strings are hexadecimal, most-significant
byte first. Each proposed golden-fixture outcome is explicit; none uses a
combined “valid/unsupported” result.

| Value | Proposed serialized bytes | Candidate classification and outcome | Proposed golden-fixture outcome |
|---|---|---|---|
| Finite value | Its IEEE-754 binary64 representation, big-endian | `RECOMMENDED_FOR_APPROVAL`: one canonical record | Valid |
| Positive zero | `00 00 00 00 00 00 00 00` | `RECOMMENDED_FOR_APPROVAL`: preserve positive zero | Valid |
| Negative zero | `80 00 00 00 00 00 00 00` | `RECOMMENDED_FOR_APPROVAL`: preserve negative zero | Valid |
| Positive infinity | `7f f0 00 00 00 00 00 00` if accepted | `UNRESOLVED`: either accept this exact value or reject | Unresolved; valid under accept option, invalid under reject option |
| Negative infinity | `ff f0 00 00 00 00 00 00` if accepted | `UNRESOLVED`: either accept this exact value or reject | Unresolved; valid under accept option, invalid under reject option |
| NaN | No canonical bytes currently selected | `RECOMMENDED_FOR_APPROVAL`: reject all NaN encodings; alternative requires approval of one exact pattern | Invalid under proposed rejection; an acceptance fixture requires the approved exact pattern |

NUL-containing and invalid-UTF-8 strings are valid **candidate pool values**;
they must not be confused with SYMB names, which have separate text rules.
The constant-pool type inventory is independent of whether every type is
allowed in parameter defaults. No array, object, resource, closure, or new
binary type is defined by this candidate.

Candidate ordering is type ID, then exact canonical raw payload bytes; int64
and float ordering is by their serialized bytes. Duplicate `(type, payload)`
records reject. These ordering and duplicate rules affect canonical bytes and
are not D-04 by themselves.

### 4.3 Empty CONS choice

| Option | Wire form / effect | Consequences |
|---|---|---|
| A — approve candidate | Keep a 32-byte `SPPCONS1` header with `recordCount=0` and `recordAreaLength=0`; reject a zero-length outer payload. | Supports a canonical empty pool and programs with no constants; any CONS reference then fails index validation. |
| B — reject zero records | Require at least one record while retaining the fixed header. | Makes otherwise empty/no-constant programs require a dummy constant or fail; changes the candidate acceptance boundary and canonical output. |
| C — replacement | Request a replacement schema only if the maintainer wants a different representation already supported by an explicit new proposal. | No alternative empty encoding is currently specified; do not invent one. |

**Decision C-01 — CONS framing and exact lengths**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for complete CONS framing
conformance.

**Authoritative references:** R-08/R-09 baseline and D-04; candidate bytes are
`docs/specs/SPEC-SERIALIZED-CODE.md:31-78,137-147`.

**Candidate rule:** Approve the tables above, BE integer encodings, exact
`32 + recordAreaLength` length, checked arithmetic, and rejection of malformed
or trailing data.

**Why:** Without a fixed header/record grammar, independent readers and writers
cannot interoperate.

**Options:** A — approve candidate; B — specify exact field/length changes;
C — reject and request replacement.

**Consequences:** Binary/canonical: selects one framing grammar; cross-Section:
none directly; static: enables record indexing; Runtime: none.

**Parser / Serializer / Verifier:** Parser checks framing and indexes;
serializer emits exact bytes; verifier consumes parsed indexes only.

**Recommended option:** A, subject to maintainer confirmation of every row.

**Rationale:** Fixed widths and exact length checks are simple to validate and
fit the accepted outer bounds.

**Remains unresolved:** Empty-pool choice, float acceptance, default value
eligibility, and proposed aggregate limits.

**Decision C-02 — Empty CONS representation**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for the empty-pool CONS
case only; it does not block parsing non-empty CONS pools.

**Authoritative references:** ADR-001 leaves empty validity to payload
schemas; candidate
`docs/specs/SPEC-SERIALIZED-CODE.md:42-58`;
status `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:274-277`.

**Candidate rule:** 32-byte header, zero records, zero record area; zero-byte
outer payload invalid.

**Why:** Empty CONS is distinct from a missing required Section and determines
whether zero-constant Programs have a representation.

**Options:** A — approve candidate; B — reject zero-record pools; C — request a
new explicit encoding.

**Consequences:** Binary/canonical: defines the empty encoding; cross-Section:
CONS references still require in-range records (SYMB has no CONS reference);
static: no constants means any `CONST` or default reference fails; Runtime:
none.

**Parser / Serializer / Verifier:** Parser recognizes header-only pool;
serializer emits it; verifier rejects invalid constant indexes.

**Recommended option:** A.

**Rationale:** It preserves required Section presence without inventing a
dummy constant.

**Remains unresolved:** CODE zero-Unit validity and whether a whole package
with no executable work is useful.

**Decision C-03 — CONS types and raw strings**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for complete candidate
CONS type-inventory and raw-string conformance.

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:59-106`.

**Candidate rule:** The candidate inventory includes five type IDs, including
Float64, with the exact encodings in §4.2; strings are arbitrary PHP bytes,
including NUL and invalid UTF-8. C-03 decides whether Float64 exists as a CONS
record type. It does not by itself decide whether Profile 1.0 accepts any
Float64 values; C-05 through C-07 govern value-level behavior only if Float64
is included.

**Why:** Type inventory and byte treatment determine payload lengths,
canonical sort keys, and default references.

**Options:** A — approve candidate; B — change a specific type/encoding; C —
request a replacement type registry.

**Consequences:** Binary/canonical: exact type/length mapping; cross-Section:
defaults must reference a permitted type; static: CONST indexes remain
type-agnostic unless semantics require otherwise; Runtime: value semantics
remain separate.

**Parser / Serializer / Verifier:** Parser validates type-length pairs;
serializer preserves raw string bytes; verifier checks index existence.

**Recommended option:** A; keep default eligibility a separate decision.

**Dependencies:** C-05, C-06, and C-07 are conditional on this type-inventory
decision. If C-03 excludes Float64, none has an active Profile 1.0 encoding
to govern; their future-profile policy may still be recorded separately.

**Rationale:** This avoids conflating pool representation with use-site policy.

**Remains unresolved:** Whether C-03 includes Float64 and, if it does, the
value-level rules under C-05–C-07; which values are eligible as defaults
remains separate.

**Decision C-04 — CONS ordering and duplicate encoded records**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:137-147`.

**Candidate rule:** Sort records by type ID, then the selected canonical
payload bytes. The serialized Parser rejects duplicate encoded records under
the selected type/payload identity.

**Why:** Canonical ordering determines stable constant indexes; duplicate
encoded records must not create multiple indexes for the same encoded value.

**Options:** A — approve this order and Parser rejection rule; B — define an
exact alternative order or encoded identity; C — request replacement.

**Consequences:** Binary/canonical: rejects noncanonical order and duplicate
encoded records; cross-Section: referenced ordinals follow canonical order;
static: operands must use the final indexes; Runtime: none.

**Parser / Serializer / Verifier:** Parser rejects duplicate encoded records
and noncanonical order; serializer orders the already-constructed pool;
verifier consumes stable indexes.

**Recommended option:** A.

**Rationale:** Bytewise order is deterministic and duplicate encoded-record
rejection is a clear wire-validity rule. Compiler pool construction is a
separate decision.

**Remains unresolved:** Compiler treatment of duplicate semantic constants
(C-09), floating-point identity, and resource caps.

**Decision C-09 — Duplicate semantic constants during pool construction**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for canonical serializer
conformance; this does not block parsing unrelated CONS records.

**References:** Candidate sorting and duplicate records
`docs/specs/SPEC-SERIALIZED-CODE.md:137-147`; C-04 and floating-point decisions
C-05–C-07 in this package.

**Candidate rule:** Decide before serialization whether the Compiler interns
duplicate semantic constants and remaps every index, or rejects them before
emitting CONS. This concerns semantic duplicates in compiler pool construction;
the Parser's duplicate encoded-record rejection is decided separately by C-04.

**Why:** Pool construction must not leave duplicate handling to a vague
“deduplicates or errors” serializer behavior.

**Options:** A — intern duplicates and remap every operand/default index
before serialization; B — reject duplicate semantic constants before
serialization; C — request another explicit compiler-pool policy.

**Consequences:** Binary/canonical: A emits one index per identity and B
rejects duplicate source values; cross-Section: A requires complete index
remapping across every affected reference, including bytecode operands and
parameter-default references; static: all operands/default references must
remain valid; Runtime: no value behavior changes.

**Parser / Serializer / Verifier:** Parser rejects duplicate encoded records
if C-04's candidate canonical-format rule is approved; that parser rule is
separate from this compiler-pool decision. Serializer applies A or B before
writing bytes; verifier uses the resulting indexes.

**Identity requirement:** If interning is selected, define a key from the
selected canonical constant type and its exact canonical payload bytes, never
PHP loose equality. Apply that relation to every selected encoding: null and
Boolean payloads; signed-integer bytes; raw string bytes without text
normalization; and binary64 bytes. Positive and negative zero are distinct if
C-05 preserves their distinct encodings, and may merge only if an approved
normalization makes their canonical bytes identical. If infinity is accepted,
use its selected exact bytes; if NaN is supported, it needs one selected
canonical encoding before it can have a deterministic identity. Compiler
interning must remap every affected operand and parameter-default reference
consistently.

**Option status:** Neither compiler behavior is selected or approved.

**Rationale:** Both interning with complete remapping and pre-serialization
rejection can be deterministic; the maintainer must choose.

**Remains unresolved:** The maintainer's choice between interning and
pre-serialization rejection, and the float encoding decisions that feed
identity.

**Decision C-05 — Finite floats and signed zero**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for finite and signed-zero
Float64 conformance only when C-03 includes Float64; it does not block CONS
framing or non-float constant parsing.

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:113-125`.

**Dependency:** This decision is active for Profile 1.0 only if C-03 includes
Float64. If C-03 excludes it, C-05 has no active Profile 1.0 encoding to
govern.

**Candidate rule:** If Float64 is included, finite values use IEEE-754
binary64 BE; `+0` is
`00 00 00 00 00 00 00 00`; `-0` is
`80 00 00 00 00 00 00 00`; preserve sign and do not normalize.

**Why:** PHP/compiler output and bytewise canonical ordering must distinguish
or intentionally collapse signed zero.

**Options:** A — support finite values and preserve the candidate signed-zero
encodings; B — support finite values but normalize one or both zero signs to
positive zero; C — reject all Float64 values in Profile 1.0. Under C, C-06 and
C-07 impose no active Profile 1.0 value policy; reconcile C-03's type
inventory with the rejection, and treat any infinity/NaN policy as future
profile work.

**Consequences:** Binary/canonical: A preserves exact sign bit; B merges two
values under serialization; cross-Section: defaults inherit this decision;
static: equality semantics must not be inferred from byte order; Runtime:
numeric semantics remain PHP-subset-defined.

**Parser / Serializer / Verifier:** Parser accepts only approved encodings;
serializer preserves or normalizes as chosen; verifier checks valid pool index.

**Recommended option:** A, only if C-03 includes Float64; not an approval.

**Rationale:** Preserves source-observable IEEE signed-zero distinction and
candidate determinism.

**Remains unresolved:** Finite/signed-zero behavior if C-03 includes Float64;
Infinity and NaN are separately conditional under C-06/C-07. Default
eligibility remains separate.

**Decision C-06 — Positive and negative infinity**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for Profile 1.0 Infinity
conformance only if C-03 includes Float64 and C-05 selects finite-value
support (Option A or B);
otherwise this is inactive for Profile 1.0 and does not block framing or
other constant types.

**Dependency:** C-06 is an active Profile 1.0 value decision only if C-03
includes Float64 and C-05 selects finite-value support (Option A or B). If
either condition fails, any Infinity choice is future-profile policy, not an
additional Profile 1.0 requirement.

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:113-134`;
status `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:36,157-159`.

**Candidate bytes:** Positive infinity is `7f f0 00 00 00 00 00 00`;
negative infinity is `ff f0 00 00 00 00 00 00`.

**Why:** Neither acceptance nor rejection has maintainer approval; fixtures
cannot be ambiguous.

**Options:** If C-03 includes Float64 and C-05 selects finite-value support
(Option A or B): A — accept both exact IEEE bit patterns; B — reject both in
Profile 1.0 and consider later-profile support; C — request a different
explicit canonical rule. If C-03 excludes Float64 or C-05 rejects all
Float64 values, record any choice only for a future profile.

**Consequences:** Binary/canonical: A fixes bytes; B fixes invalidity; cross:
defaults follow the pool rule; static: verifier must not depend on Compiler
ability; Runtime: arithmetic semantics would need separate treatment.

**Parser / Serializer / Verifier:** Must all implement the same selected
accept/reject rule.

**Recommended option:** B for the initial profile only if C-03 includes
Float64 and C-05 selects finite-value support; this is a recommendation, not
an accepted rule. If either condition fails, C-06 is inactive for Profile
1.0.

**Rationale:** Avoids accepting exceptional values before their constant,
ordering, and runtime arithmetic semantics are fully specified; this is a
recommendation, not an accepted rule.

**Remains unresolved:** Profile 1.0 Infinity acceptance only if Float64
values are enabled; otherwise only a future-profile encoding and Runtime
behavior remain open.

**Decision C-07 — NaN**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for Profile 1.0 NaN
conformance only if C-03 includes Float64 and C-05 selects finite-value
support (Option A or B);
otherwise this is inactive for Profile 1.0 and does not block framing or
other constant types.

**Dependency:** C-07 is an active Profile 1.0 value decision only if C-03
includes Float64 and C-05 selects finite-value support (Option A or B).
Otherwise any NaN policy is future-profile policy, not an additional Profile
1.0 requirement.

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:120-135`;
status `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:36,85`.

**Candidate rule:** If C-03 includes Float64 and C-05 selects finite-value
support, the candidate rejects NaN and chooses no canonical NaN payload. The
candidate specifies no NaN byte pattern, so expected accepted bytes are not
determinable unless Option B is selected and its exact pattern is approved.

**Why:** IEEE-754 admits many NaN payloads/signs; accepting them without one
encoding makes canonicalization ambiguous.

**Options:** If C-03 includes Float64 and C-05 selects finite-value support:
A — reject all NaN bit patterns; B — accept one specified quiet NaN bit
pattern and reject all others; C — request replacement. If C-03 excludes
Float64 or C-05 rejects all Float64 values, record any choice only for a
future profile.

**Consequences:** Binary/canonical: A has no serialized NaN; B must specify
exact bytes; cross: defaults inherit decision; static: no special numeric
folding is implied; Runtime: NaN production/propagation remains a separate
semantic question.

**Parser / Serializer / Verifier:** Parser/serializer enforce the selected
pattern policy; verifier validates referenced records.

**Recommended option:** A only if C-03 includes Float64 and C-05 selects
finite-value support; this remains a recommendation, not an accepted rule.
If either condition fails, C-07 is inactive for Profile 1.0.

**Rationale:** Avoids payload-dependent identity and matches the candidate
rejection recommendation.

**Remains unresolved:** Profile 1.0 NaN handling only if Float64 values are
enabled; Runtime arithmetic behavior remains separate if NaN can arise
independently of serialized constants.

**Decision C-08 — Independence of pool expressiveness and default eligibility**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for parameter-default reference
validation only. It does not block CONS binary framing or record parsing; the
exact default type set is F-05.

**Candidate references:** D-03 at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:24`; candidate default
references `docs/specs/SPEC-SERIALIZED-CODE.md:406-435`.

**Candidate rule:** Decide whether CONS pool expressiveness is independent of
parameter-default eligibility. CONS framing and record parsing can be
specified independently; this card determines whether a structurally valid
CONS value may be restricted by its parameter-default use site. F-05 alone
selects the exact allowed default types.

**Why:** A constant may be a valid `CONST` operand while still being
ineligible as a parameter default.

**Options:** A — approve independent pool expressiveness and use-site default
eligibility; B — constrain the pool itself to exactly the types approved for
defaults; C — request another explicit relationship.

**Consequences:** Binary/canonical: neither choice changes CONS record
framing; cross: F-05 selects the default-eligible types in the relationship
chosen here; static: a structurally valid CONS value can still be an invalid
parameter-default reference, and validation of that use site waits on C-08
and F-05; Runtime: no dynamic default evaluation is implied.

**Parser / Serializer / Verifier:** Parser checks CONS structure and record
types independently, then distinguishes that result from cross-Section
parameter-default eligibility; serializer follows C-08 and F-05; static
validation checks default references against F-05 under the relationship
selected by C-08.

**Recommended option:** A; it separates constant-pool representation from
the exact default subset decided by F-05.

**Rationale:** It avoids restricting `CONST` values merely because some types
are not permitted in parameter defaults.

**Remains unresolved:** Whether pool expressiveness is independent of default
eligibility; F-05 remains the sole decision on the exact default type set.

## 5. SYMB decisions and proposed layout

Candidate references: `docs/specs/SPEC-SERIALIZED-CODE.md:149-294`;
status `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:37,45,100-108`.

### 5.1 Header and record byte layout

| Offset | Field | Width | Encoding / allowed value | Candidate validation | Status |
|---:|---|---:|---|---|---|
| 0 | Magic | 8 | ASCII `SPPSYMB1` | Exact match | `RECOMMENDED_FOR_APPROVAL` |
| 8 | Schema major | 2 | U16BE `1` | Exact | `RECOMMENDED_FOR_APPROVAL` |
| 10 | Schema minor | 2 | U16BE `0` | Exact | `RECOMMENDED_FOR_APPROVAL` |
| 12 | Header size | 4 | U32BE `32` | Exact | `RECOMMENDED_FOR_APPROVAL` |
| 16 | Symbol count | 4 | U32BE | Equal parsed records; proposed max 65,536 | Layout/max respectively `RECOMMENDED_FOR_APPROVAL` |
| 20 | Record-area length | 4 | U32BE bytes | Equal exact bytes after header | `RECOMMENDED_FOR_APPROVAL` |
| 24 | Reserved | 8 | Zero | Reject nonzero | `RECOMMENDED_FOR_APPROVAL` |
| 32 | First record | Variable | Consecutive records | Exact end is `32 + recordAreaLength` | `RECOMMENDED_FOR_APPROVAL` |

| Record-relative offset | Field | Width | Encoding / allowed value | Candidate validation | Status |
|---:|---|---:|---|---|---|
| 0 | Category | 4 | U32BE: `1` Function, `2` variable, `3` source path | Reject other categories | `RECOMMENDED_FOR_APPROVAL` |
| 4 | Name byte length | 4 | U32BE | Must fit record area and chosen name limit | `RECOMMENDED_FOR_APPROVAL` |
| 8 | Canonical name bytes | Declared length | Category-specific bytes | Validate category grammar and canonical ordering | `RECOMMENDED_FOR_APPROVAL` |

The record ordinal is the implicit zero-based symbol index. No per-record
padding is present. Exact payload length is `32 + recordAreaLength`; reject
truncation, overflow, duplicate identities, malformed names, and trailing
bytes. Candidate limits are 65,536 records, 255 bytes per name, and 8 MiB
aggregate record area; none is approved by D-01–D-06
(`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:39-64`).

The candidate empty representation is a 32-byte header with zero records and
zero record-area length. A header-only payload may be structurally valid under
the candidate schema, subject to S-01 approval. The outer SYMB Section remains
required by ADR-001; an absent Section or zero-byte payload is not equivalent
to this representation (`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85`;
`docs/specs/SPEC-SERIALIZED-CODE.md:149-194`).

Structural validity is distinct from package-level validity. Under the
candidate cross-Section mapping, a CODE Unit that references a source-path
symbol requires an in-range SYMB category-3 reference; if K-03 ultimately
requires one or more Units and K-02 requires each Unit to have that valid
source reference, an empty SYMB cannot satisfy those references. Candidate
Function descriptors, parameters, and Slots may also require category-1 or
category-2 entries when those features exist. Conversely, an empty SYMB pool
does not by itself prove every package invalid: that conclusion depends on the
approved Unit minimum, source-reference rule, present features, and their
cross-Section references.

### 5.2 Identity categories

| Category | Candidate canonicalization | Unresolved boundary |
|---|---|---|
| Function | Lowercase ASCII `A-Z`; reject stored ASCII uppercase; compare/sort non-ASCII bytes exactly; valid UTF-8; no Unicode normalization/case-folding. | Exact PHP function-segment grammar, namespace fallback, alias case behavior. |
| Variable | Exact text with one leading `$`; case-sensitive byte equality/order; valid UTF-8; reject extra `$`, dynamic/namespace syntax, braces/brackets, whitespace/control, slash/backslash/NUL. | Exact non-ASCII PHP variable identifier grammar. |
| Source path | Package-relative UTF-8, slash-separated, no normalization; reject absolute paths, empty/`.`/`..` components, trailing slash, backslash/control bytes, drive-absolute forms (`C:/...`, `C:\...`), UNC/device paths, drive-specifying first-component colon, and duplicate canonical paths; sort exact stored bytes. | Filesystem-independent identity; no realpath, symlink resolution, case-fold, or host normalization is specified. |

Candidate records are ordered by category ID and then exact canonical name
bytes; duplicate canonical identities within a category reject. Function
identity comparison folds ASCII letters only; variable and source-path
identity comparisons are byte-exact. These are candidate canonicalization
rules, not consequences of UTF-8 validity.

Path identity is a serialized package identity, not filesystem path
resolution. The candidate's syntactic restrictions do not authorize a reader
to resolve paths on the host filesystem. Unit ID assignment by canonical
source-path ordering is a separate CODE candidate rule.

**Decision S-01 — SYMB framing, record grammar, and empty pool**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:149-194`.

**Candidate rule:** Approve the 32-byte header, 8-byte record prefix, category
IDs, implicit ordinal indexes, exact length, and the candidate allowance for a
header-only zero-record pool.
**Why:** Header/table shape determines all symbol offsets and references.

**Options:** A — approve candidate; B — specify exact field/record changes; C —
replace the format.

**Consequences:** Binary/canonical: one framing and candidate empty-pool form;
cross: a zero-record pool is structurally distinct from an absent Section, but
cannot satisfy any required category/index reference; static: whether an empty
pool makes a package invalid depends on K-02/K-03 and which Function/parameter/
Slot features are present; Runtime: none.

**Parser / Serializer / Verifier:** Parser validates records; serializer sorts
and assigns ordinals; verifier consumes validated category/index pairs.

**Recommended option:** A, retaining each numeric cap as unapproved.

**Rationale:** Fixed-width prefix and implicit indexes are bounded and
deterministic.

**Remains unresolved:** Category-specific identifier grammar, canonical order,
and source-name resolution.

**Decision S-02 — Function symbol canonical identity**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:196-239`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:45,100-108`.

**Candidate rule:** ASCII-only case folding via lowercase `A-Z`; stored
uppercase ASCII rejects; UTF-8 validity required for non-ASCII bytes; no
Unicode normalization or case folding; forbidden syntaxes and empty namespace
segments reject.

**Why:** UTF-8 validity does not establish a valid PHP identifier or unique
source-to-SYMB mapping.

**Options:** A — approve the candidate's ASCII transform and explicitly bound
the Profile 1.0 grammar; B — define a different precise segment grammar; C —
request a replacement identity proposal.

**Consequences:** Binary/canonical: stored name bytes and ordering fixed;
cross: FUNC symbol identity depends on it; static: calls cannot resolve
deterministically until grammar/name mapping is decided; Runtime: PHP name
lookup must not be inferred from UTF-8 alone.

**Parser / Serializer / Verifier:** Parser validates canonical bytes;
serializer applies agreed case transform; verifier compares identities under
one agreed rule.

**Recommended option:** A, with an explicit ASCII identifier subset if
maintainers want a bounded initial profile; this subset itself needs approval.

**Rationale:** Avoids an unbounded Unicode/PHP grammar while retaining the
candidate's byte-stable rule.

**Remains unresolved:** Exact non-ASCII grammar and namespace/import
resolution.

**Decision S-03 — Variable symbol identity**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:240-268`.

**Candidate rule:** Exactly one permitted leading `$`, case-sensitive
byte-exact identity, valid UTF-8, no additional `$` or listed dynamic/path
syntax.

**Why:** Locals and parameter Slots refer to SYMB category 2; malformed
identity rules make slot binding ambiguous.

**Options:** A — approve candidate restrictions plus a bounded identifier
grammar; B — define a different exact grammar; C — request replacement.

**Consequences:** Binary/canonical: exact bytes preserved; cross: parameter and
Slot symbols resolve by category; static: per-owner duplicate detection and
local identity checks become deterministic; Runtime: cell binding remains
D-02 architecture.

**Parser / Serializer / Verifier:** Parser checks text and category;
serializer emits canonical bytes; verifier checks slot references/uniqueness.

**Recommended option:** A, while explicitly separating UTF-8 from identifier
validity.

**Rationale:** Constrains dynamic variable syntax without claiming broader PHP
support.

**Remains unresolved:** Non-ASCII identifier grammar.

**Decision S-04 — Source path identity and Unit ID derivation**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:269-294,515-520`;
D-01 at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:18-27`.

**Candidate rule:** Package-relative slash-separated UTF-8 paths, no
normalization, forbidden absolute/dot/parent/empty components, exact stored
byte sorting; Unit IDs contiguous in that order.

**Why:** Source path bytes determine ordering and therefore Unit IDs/source
references.

**Options:** A — approve the candidate syntactic identity and sorting; B —
specify a precise alternate normalization; C — request replacement.

**Consequences:** Binary/canonical: source-symbol bytes and Unit order fixed;
cross: `sourceSymbolIndex` binds to one path; static: owner Unit IDs stable;
Runtime: host filesystem lookup remains outside this rule.

**Parser / Serializer / Verifier:** Parser validates path form; serializer
orders exact bytes and assigns IDs; verifier validates source/owner indexes.

**Recommended option:** A, explicitly stating serialization does not call
`realpath()` or resolve symlinks.

**Rationale:** Avoids OS-dependent identity and preserves reproducible builds.

**Remains unresolved:** Whether compiler source discovery imposes additional
path constraints.

**Decision S-05 — Namespace and import resolution subset**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:224-247`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:45,100-108`.

**Candidate rule:** Maps fully-qualified names, namespace-relative names, and
simple `use function`/`as` imports; group imports, PHP fallback, and alias
case behavior remain unresolved.

**Why:** FUNCTION_CALL validation needs exactly one canonical identity, not
just a syntactically valid string.

**Options:** A — approve only the listed source forms and reject unsupported
forms; B — specify exact additional forms and precedence; C — request a
replacement resolution subset.

**Consequences:** Binary/canonical: no new field layout; cross: symbol names
must map consistently; static: direct call target resolution is blocked until
source forms are fixed; Runtime: dynamic callable lookup is not added.

**Parser / Serializer / Verifier:** Parser checks serialized identity;
serializer resolves only approved source forms; verifier resolves calls
against descriptors without performing PHP runtime lookup.

**Recommended option:** A.

**Rationale:** Small deterministic subset avoids implementing unrestricted PHP
name resolution.

**Remains unresolved:** Fallback, group imports, alias case, and non-ASCII
grammar unless expressly decided in A.

## 6. FUNC decisions and proposed layout

Candidate references: `docs/specs/SPEC-SERIALIZED-CODE.md:296-472`;
status `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:38-42,154-156`.

### 6.1 FUNC header, tables, and exact length

All offsets are relative to the beginning of FUNC in the candidate. Ordering
is fixed: 32-byte header, descriptor table, parameter table, Function Local
Slot table. Let `N` be descriptor count, `P` the sum of descriptor total
parameter counts, and `S` the sum of descriptor Function Local Slot counts:

```text
descriptorTableOffset    = 32
parameterTableOffset     = 32 + 40*N
functionSlotTableOffset  = parameterTableOffset + 8*P
sectionLength            = functionSlotTableOffset + 4*S
```

All sums/products must be checked before use. `P` and `S` are derived from
descriptors, not trusted as independent header counts. Header offsets must
equal the equations; no holes, overlap, unclaimed records, or trailing bytes
are allowed.

| Header offset | Field | Width | Encoding / value | Status |
|---:|---|---:|---|---|
| 0 | Magic | 8 | ASCII `SPPFUNC1` | `RECOMMENDED_FOR_APPROVAL` |
| 8 | Schema major | 2 | U16BE `1` | `RECOMMENDED_FOR_APPROVAL` |
| 10 | Schema minor | 2 | U16BE `0` | `RECOMMENDED_FOR_APPROVAL` |
| 12 | Header size | 4 | U32BE `32` | `RECOMMENDED_FOR_APPROVAL` |
| 16 | Function descriptor count | 4 | U32BE `N` | `RECOMMENDED_FOR_APPROVAL` |
| 20 | Descriptor table offset | 4 | U32BE `32` | Layout recommendation; offsets relative to FUNC |
| 24 | Parameter table offset | 4 | U32BE `32 + 40*N` | Layout recommendation |
| 28 | Function Slot table offset | 4 | U32BE `32 + 40*N + 8*P` | Layout recommendation |

| Descriptor-relative offset | Field | Width | Encoding / validation | Status |
|---:|---|---:|---|---|
| 0 | Function index | 4 | U32BE; contiguous from zero, descriptor order | Candidate recommendation |
| 4 | SYMB symbol index | 4 | U32BE; category 1 | Candidate recommendation; identity contract unresolved |
| 8 | Required parameter count | 2 | U16BE; `<= totalParameterCount` | Candidate recommendation |
| 10 | Total parameter count | 2 | U16BE | Candidate layout; 256 cap unapproved |
| 12 | First parameter record index | 4 | U32BE; canonical contiguous cursor | Candidate recommendation |
| 16 | First Function Slot table index | 4 | U32BE; canonical contiguous cursor | Candidate recommendation |
| 20 | Function Slot count | 4 | U32BE; at least total parameter count | Constraint approved by D-06 for ordinal mapping; exact descriptor layout candidate |
| 24 | Owner Unit ID | 4 | U32BE; identifies exactly one CODE Unit | Field/invariant approved by D-06; exact record layout candidate |
| 28 | Flags | 4 | U32BE zero | Candidate recommendation |
| 32 | Reserved | 8 | Zero | Candidate recommendation |

| Parameter-relative offset | Field | Width | Encoding / validation | Status |
|---:|---|---:|---|---|
| 0 | Default CONS index | 4 | U32BE; `0xffffffff` means required | Sentinel encoding candidate |
| 4 | Reserved | 4 | Zero | Candidate recommendation |

| Function Slot-relative offset | Field | Width | Encoding / validation | Status |
|---:|---|---:|---|---|
| 0 | SYMB variable-symbol index | 4 | U32BE; category 2 | Four-byte record and parameter-to-slot ordinal mapping are `MAINTAINER_APPROVED`; symbol details candidate |

For descriptor `i`, parameter range is
`[firstParameterRecordIndex, firstParameterRecordIndex + totalParameterCount)`;
slot range is
`[firstFunctionSlotTableIndex, firstFunctionSlotTableIndex + functionSlotCount)`.
The candidate cursor pass assigns each first index from the current cursor and
advances by that descriptor's count. At completion cursors must equal `P` and
`S`. When a table count is zero, its range claims no records and the cursor
does not advance; these aggregate tables may therefore be empty. A present
FUNC cannot have zero descriptors because its presence means at least one
Function Stream exists under the candidate.

### 6.2 FUNC structural decisions

**Decision F-01 — FUNC table layout, offsets, aggregation, and exact length**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:296-387`.

**Candidate rule:** Adopt the equations, order, record sizes, cursor validation,
zero-count rules, and exact Section length in §6.1.

**Why:** Without an exact table geometry, parsers cannot locate or canonicalize
parameter and Slot records.

**Options:** A — approve candidate; B — provide exact equation/table changes;
C — request a replacement layout.

**Consequences:** Binary/canonical: one table order; cross: aggregate ranges
must match descriptors; static: parsed signature/locals become addressable;
Runtime: none.

**Parser / Serializer / Verifier:** Parser uses checked sums and exact cursors;
serializer emits contiguous tables; verifier reads validated descriptors.

**Recommended option:** A, with all index/offset calculations checked.

**Rationale:** The equations fully determine empty and non-empty table spans.

**Remains unresolved:** Whether descriptor identity duplicates reject and
which defaults are eligible.

**Decision F-02 — FUNC presence and Function Stream correspondence**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:522-623,588-623`;
accepted coordination D-04 at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`.

**Candidate rule:** FUNC absent iff CODE Function Stream count is zero;
otherwise present, descriptor and stream counts equal, one-to-one mapping.

**Why:** Count and mapping mismatch can create unverified or unowned code.

**Options:** A — approve candidate; B — specify a different presence/mapping
rule; C — request replacement.

**Consequences:** Binary/canonical: deterministic Section presence; cross:
reject unmatched/multiple mappings; static: each Function body has one
descriptor; Runtime: registration timing remains separate.

**Parser / Serializer / Verifier:** Parser checks section/count/map;
serializer emits paired records; verifier processes each mapped stream once.

**Recommended option:** A.

**Rationale:** A one-to-one mapping closes dangling and duplicate stream cases.

**Remains unresolved:** Broader registration and declaration activation.

**Decision F-03 — Descriptor indexes, symbol reference, and owner Unit**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**Candidate references:** `docs/specs/SPEC-SERIALIZED-CODE.md:348-387,714-770`;
D-06 at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`.

**Candidate rule:** Function indexes contiguous from zero; SYMB category-1
reference; ownerUnitId identifies exactly one CODE Unit; flags/reserved zero.

**Why:** Static call and stream validation need a unique descriptor, symbol,
and owner. D-06 accepts the ownerUnitId consistency invariant, not every
descriptor field/encoding.

**Options:** A — approve candidate checks; B — define specific field or
reference changes; C — request replacement.

**Consequences:** Binary/canonical: fixes descriptor order; cross: resolves
owner/symbol; static: enables call target checks; Runtime: declaration
registration still undecided.

**Parser / Serializer / Verifier:** Parser checks bounds/categories/owner;
serializer assigns deterministic indexes; verifier binds streams/calls.

**Recommended option:** A, keeping D-06 unchanged.

**Rationale:** Required for sound linkage; does not decide runtime activation.

**Remains unresolved:** Function name grammar and duplicate descriptor policy.

**Decision F-04 — Parameter records, ordering, and required sentinel**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**Candidate references:** `docs/specs/SPEC-SERIALIZED-CODE.md:387-435`;
D-03 at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:24`.

**Candidate rule:** 8-byte parameter records; required parameters first and
use `0xffffffff`; optional records use a real CONS index; required count does
not exceed total count.

**Why:** Parameter ordinal and optionality determine call arity and default
lookups.

**Options:** A — approve candidate sentinel/order; B — specify another
sentinel/representation; C — request replacement.

**Consequences:** Binary/canonical: fixed record interpretation; cross:
optional records reference CONS; static: derives minimum/maximum arity;
Runtime: default evaluation is not specified here.

**Parser / Serializer / Verifier:** Parser validates sequence/sentinel;
serializer emits sentinel only for required parameters; verifier enforces
static arity.

**Recommended option:** A, separately deciding the default value domain.

**Rationale:** No extra parameter flag is needed and the range is explicit.

**Remains unresolved:** 256 cap, default eligibility, and runtime default
evaluation.

**Decision F-05 — Exact constant types eligible for parameter defaults**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**Candidate reference:** `docs/specs/SPEC-SERIALIZED-CODE.md:406-435`;
D-03 at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:24,39,154-156`.

**Candidate rule:** Choose the exact CONS constant types that optional
parameter defaults may reference. The candidate subset is null, bool, int64,
float, and string; array and other PHP constant-expression defaults remain
excluded unless separately designed and approved. Apply this list consistently
with C-08's pool/default relationship. Allowing the float type does not
override C-05–C-07's selected value-level float encoding policy.

**Why:** D-03 accepts constant defaults but does not define the permitted
constant types.

**Options:** A — approve the candidate null/bool/int64/float/string subset;
B — approve a narrower, explicitly enumerated subset; C — request a separately
specified extension for additional types. This is the only decision that
selects the exact allowed type set.

**Consequences:** Binary/canonical: no array encoding is added; cross: each
default reference must resolve to an in-range CONS record of a selected type;
static: optional arity/default metadata is deterministic; Runtime: no
expression evaluation is implied.

**Parser / Serializer / Verifier:** Parser resolves references/types;
serializer writes approved constants; verifier validates descriptor and call
arity.

**Recommended option:** A for Profile 1.0, provided C-08 confirms that pool
expressiveness may exceed default eligibility.

**Rationale:** The proposed scalar/null subset uses bounded candidate
encodings; arrays require a separate recursive-format decision. This does not
reopen or narrow D-03.

**Remains unresolved:** The exact type-set decision; C-08's relationship
decision; later-profile arrays/expressions.

**Decision F-06 — Function Slot and parameter-to-slot mapping**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Accepted sub-rules preserved:** The four-byte Slot record and
parameter-to-slot ordinal mapping remain `MAINTAINER_APPROVED` by D-06.

**Priority:** `BLOCKS_STATIC_VALIDATION`

**References:** D-02/D-06 at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:20-27`; candidate
`docs/specs/SPEC-SERIALIZED-CODE.md:435-472`.

**Candidate rule:** First `totalParameterCount` slots map ordinal-for-ordinal
to parameters; remaining slots represent Function locals; all references are
SYMB category 2; duplicate variable symbols reject within a Function.

**Why:** Slot indexes are owner-local and parameter binding must be stable.

**Options:** A — preserve accepted mapping and approve remaining candidate
validation; B — request replacement only for the unapproved details.

**Consequences:** Binary/canonical: four-byte Slot record is fixed; cross:
category-2 references bind to variables; static: local bounds/duplicates are
checkable; Runtime: cell binding remains D-02 architecture.

**Parser / Serializer / Verifier:** Parser checks table ranges and symbols;
serializer emits parameter Slots first; verifier bounds local operands.

**Recommended option:** A, preserving the approved mapping exactly.

**Rationale:** It follows D-02/D-06 without importing broader Runtime behavior.

**Remains unresolved:** Name grammar and whether duplicate symbols have
additional cross-Function meaning.

**Decision F-07 — Duplicate FUNC descriptor identity vs registration**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Separate unresolved contract:** Broader Function Registration semantics
remain `UNRESOLVED` under R-02.

**Priority:** `BLOCKS_STATIC_VALIDATION`

**Candidate references:** `docs/specs/SPEC-SERIALIZED-CODE.md:220-221,464-467,852`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:42,285-289`.

**Candidate rule:** Reject two FUNC descriptors with the same canonical
Function identity as a narrow structural rule; do not infer registration
timing/collision behavior.

**Why:** Static calls cannot resolve to exactly one descriptor if duplicate
identities are allowed.

**Options:** A — approve duplicate-descriptor rejection; B — permit duplicates
only if a separately specified call resolution disambiguates them; C — request
replacement.

**Consequences:** Binary/canonical: A rejects duplicate identity descriptors;
cross: SYMB can still have one canonical record; static: A makes call target
resolution unique; Runtime: registration semantics remain separate.

**Parser / Serializer / Verifier:** Parser checks identity uniqueness;
serializer rejects ambiguous descriptors; verifier requires exactly one call
target.

**Recommended option:** A.

**Rationale:** Avoids ambiguous static links without choosing package-eager or
Unit-initialized registration.

**Remains unresolved:** Runtime collision handling, conditional declarations,
registration timing, and serialization-order effects.

## 7. CODE decisions and proposed layout

Candidate references: `docs/specs/SPEC-SERIALIZED-CODE.md:473-623`;
accepted CODE invariants D-05/D-06 at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`.

### 7.1 Header and table records

| Offset | Header field | Width | Encoding / allowed value | Status |
|---:|---|---:|---|---|
| 0 | Magic | 8 | ASCII `SPBCODE1` | `RECOMMENDED_FOR_APPROVAL` |
| 8 | Schema major | 2 | U16BE `1` | `RECOMMENDED_FOR_APPROVAL` |
| 10 | Schema minor | 2 | U16BE `0` | `RECOMMENDED_FOR_APPROVAL` |
| 12 | Header size | 4 | U32BE `32` | `RECOMMENDED_FOR_APPROVAL` |
| 16 | Unit count | 4 | U32BE | Candidate count; proposed cap unapproved |
| 20 | Function Stream count | 4 | U32BE | Candidate count |
| 24 | Total CODE length | 4 | U32BE; candidate requires exact payload length | Total-length field width and exact-length rule are candidate details |
| 28 | Reserved | 4 | Zero | `RECOMMENDED_FOR_APPROVAL` |

| Unit record offset | Field | Width | Encoding / candidate validation | Status |
|---:|---|---:|---|---|
| 0 | Unit ID | 4 | U32BE, contiguous; ordered by ID | D-01 multiple Units approved; assignment/order candidate |
| 4 | Source symbol index | 4 | U32BE, SYMB category 3 | Field consistency approved by D-06; category/layout candidate |
| 8 | Flags | 4 | U32BE; bit 0 entry eligible, other bits zero | `RECOMMENDED_FOR_APPROVAL` |
| 12 | Unit Slot table offset | 4 | U32BE; candidate base is CODE-relative; `0xffffffff` if count zero | U32 CODE-offset width accepted; CODE-relative base and sentinel are candidate details |
| 16 | Unit Slot count | 4 | U32BE | Proposed limits unapproved |
| 20 | Unit code offset | 4 | U32BE; candidate base is CODE-relative | U32 CODE-offset width accepted; base candidate |
| 24 | Unit code length | 4 | U32BE | Candidate; zero length permitted subject to Unit decision |
| 28 | Reserved | 4 | Zero | `RECOMMENDED_FOR_APPROVAL` |

| Function Stream record offset | Field | Width | Encoding / candidate validation | Status |
|---:|---|---:|---|---|
| 0 | Stream index | 4 | U32BE contiguous from zero | `RECOMMENDED_FOR_APPROVAL` |
| 4 | FUNC descriptor index | 4 | U32BE; one-to-one mapping | Coordination approved; exact index rule candidate |
| 8 | Owner Unit ID | 4 | U32BE matching descriptor owner | Owner consistency approved by D-06; record candidate |
| 12 | Code offset | 4 | U32BE; candidate base is relative to CODE beginning | U32 CODE-offset width accepted; base candidate |
| 16 | Code length | 4 | U32BE; candidate requires > 0 | `RECOMMENDED_FOR_APPROVAL` |
| 20 | Reserved | 8 | Zero | `RECOMMENDED_FOR_APPROVAL` |
| 28 | Reserved | 4 | Zero | `RECOMMENDED_FOR_APPROVAL` |

Every Unit Local Slot record is four bytes under D-06. The candidate meaning
of those bytes as a SYMB category-2 index, and their count/ordering/sentinel
details, remain `RECOMMENDED_FOR_APPROVAL`; D-06 accepts the width, not that
payload interpretation.

### 7.2 Canonical layout and length equations

Candidate table order:

1. 32-byte CODE header.
2. Unit descriptors in Unit ID order.
3. Function Stream descriptors in stream-index order.
4. Unit Local Slot tables in Unit ID order.
5. Unit bytecode streams in Unit ID order.
6. Function bytecode streams in stream-index order.

With `U = unitCount`, `F = functionStreamCount`, and `L = aggregateUnitSlotCount`:

```text
tableEnd = 32 + 32*U + 32*F + 4*L
tableCursor starts at 32 + 32*U + 32*F
codeCursor starts at tableEnd
```

For zero Unit Slot count, candidate offset is `0xffffffff` and consumes no
bytes. For positive count, each Unit table begins at the exact cursor and
consumes `4*slotCount`. Unit code streams then consume exact lengths in Unit
order; zero-length Units use the current cursor and do not advance it.
Function streams follow and must each have positive length under the candidate.
D-06 explicitly requires no **unaccounted** CODE gaps. It does not explicitly
say either that padding is permitted or that all padding is prohibited; do not
infer either policy from that wording. The R-09 candidate's no-padding rule,
exact contiguous cursor layout, no-overlap rule, and no-trailing-byte rule
remain `RECOMMENDED_FOR_APPROVAL`; arithmetic must be checked. The maximum
complete CODE Section size remains 16 MiB under D-05, separate from proposed
per-stream/count caps.

### 7.3 CODE decision cards

**Decision K-01 — CODE header, table order, offsets, and exact payload length**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Accepted sub-rules preserved:** D-05's maximum complete CODE Section size
of 16 MiB; D-06's U32 CODE-offset field width and no-unaccounted-CODE-gap
requirement. D-06 does not explicitly state the CODE-relative base, outer
CODE Section padding policy, exact cursor algorithm, global table-overlap
rule, or outer-section trailing-byte rule. ADR-013 separately prohibits
implicit padding/alignment/trailing bytes in its bytecode artifact and
requires disjoint Function code ranges
(`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:89-100,126`); these
Function-artifact rules do not decide outer CODE Section layout.

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for complete candidate CODE
layout conformance; the accepted D-06 invariants remain fixed.

**References:** D-05/D-06 at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`; candidate
`docs/specs/SPEC-SERIALIZED-CODE.md:473-587`.

**Candidate rule:** Approve §7.1–7.2 record tables, canonical order, checked
cursor equations, and exact final-length equality.

**Why:** A reader must know every table/stream boundary without searching or
guessing.

**Options:** A — approve candidate while preserving accepted D-06 invariants;
B — amend exact fields/order/equations; C — request replacement.

**Consequences:** Binary/canonical: candidate layout is deterministic; cross:
ranges bind to owners; static: decoder gets bounded stream slices; Runtime:
none. The accepted no-unaccounted-gap rule is narrower than approval of this
exact contiguous layout.

**Parser / Serializer / Verifier:** Parser validates cursors; serializer
emits those ranges; verifier receives exact per-owner streams.

**Recommended option:** A, keeping D-05 unchanged.

**Rationale:** Cursor equality is a clear candidate check for the accepted
no-unaccounted-gap requirement; the exact equality rule itself remains open.

**Remains unresolved:** Approval of exact table/stream cursor layout,
padding/overlap/trailing-byte policy, Unit minimum/termination, and proposed
numeric limits.

**Decision K-02 — Unit records, source identity, and entry flag**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**References:** Candidate `docs/specs/SPEC-SERIALIZED-CODE.md:515-548`;
D-01/D-06 at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:18-27`.

**Candidate rule:** Unit IDs contiguous from zero in canonical source path
order; `sourceSymbolIndex` resolves category 3; bit 0 marks entry eligibility;
other flags zero; Unit Slots and code ranges use CODE-relative offsets.

**Why:** Unit identity and source references control owner indexes and stable
serialization.

**Options:** A — approve candidate; B — define a different deterministic ID or
flag contract; C — request replacement.

**Consequences:** Binary/canonical: ID/order stable; cross: source symbol and
Unit link; static: owner references checkable; Runtime: eligibility is
metadata, not selection.

**Parser / Serializer / Verifier:** Parser checks IDs/references/flags;
serializer sorts source bytes and assigns IDs; verifier treats each Unit
stream independently.

**Recommended option:** A, with no filesystem resolution.

**Rationale:** Keeps multiple independent Units and deterministic identity.

**Remains unresolved:** Which Unit is selected and what its end means.

**Decision K-03 — Minimum CODE Unit count and zero-Unit validity**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for the zero-Unit CODE
acceptance boundary; this does not block parsing CODE with Units.

**References:** Candidate
`docs/specs/SPEC-SERIALIZED-CODE.md:473-496,548-587,772-824`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:43,93-108,252-283`.

**Candidate rule:** Decide whether zero Units are valid. If valid, the
candidate representation is a 32-byte header-only CODE payload with both Unit
and Function Stream counts zero. If invalid, require at least one Unit.

**Why:** This is the package-level CODE acceptance boundary and determines
whether there are any Unit verification roots.

**Options:** A — allow zero Units and the header-only CODE representation;
B — require at least one Unit; C — specify another exact minimum.

**Consequences:** Binary/canonical: chooses whether zero-Unit CODE is valid;
cross: no Unit owners exist at zero, so no Function Stream can satisfy the
candidate owner reference; static: there are no Unit roots at zero; Runtime:
entry selection may still have no eligible Unit.

**Parser / Serializer / Verifier:** Parser validates the minimum count;
serializer emits only an allowed count; verifier has no Unit roots at zero.

**Recommended option:** B, to require at least one Unit; the minimum remains
unapproved.

**Rationale:** Avoids a package with no Unit root, without inferring the
validity of an individual zero-length Unit stream.

**Remains unresolved:** Permission for an individual zero-length Unit stream
(K-05), Unit verification semantics (V-01, V-05, V-06), and Entry Selection.

**Decision K-05 — Permission for a zero-length Unit stream**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` for the empty-Unit stream
case; this does not block parsing non-empty Unit streams.

**References:** Candidate CODE Unit length/range
`docs/specs/SPEC-SERIALIZED-CODE.md:515-548`; empty Unit discussion
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:196-202`.

**Candidate rule:** Decide whether an individual Unit may have code length
zero. Do not infer this from whether the package may contain zero Units.

**Why:** A non-empty Unit inventory can still contain an empty stream, which
has distinct range and verifier behavior.

**Options:** A — permit zero-length Unit streams, with offset at the current
CODE cursor and no bytes consumed; B — require every Unit stream to have
positive length; C — define another explicit empty-stream representation.

**Consequences:** Binary/canonical: A encodes an empty range without
advancing the cursor; cross: Unit identity and source references still apply;
static: validity/normal completion depends on V-01, V-05, and V-06; Runtime:
an empty Unit is not thereby executable or equivalent to HALT.

**Parser / Serializer / Verifier:** Parser accepts/rejects zero length per
this decision; serializer emits no bytes for A; verifier still applies the
separate Unit root/end/final-height decisions.

**Recommended option:** B unless declaration-only Unit semantics require an
empty stream; no default is selected.

**Rationale:** Empty bytecode does not imply a defined normal-termination
semantics.

**Remains unresolved:** Whether to allow zero-length streams and, if allowed,
the independent verifier semantics.

**Decision K-04 — Function Stream records and empty bodies**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**References:** Candidate
`docs/specs/SPEC-SERIALIZED-CODE.md:548-623,837-842`; D-06 at
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`.

**Candidate rule:** 32-byte records sorted by stream index; one-to-one mapping
to FUNC descriptors; ownerUnitId matches; code offsets relative to CODE;
Function code length is at least one. Each Function stream is verified from
its own local offset zero; there is no separate entry-offset field.

**Why:** Missing or empty Function code cannot satisfy ADR-013's Function
entry and fallthrough validation.

**Options:** A — approve candidate; B — define a specified empty-body encoding
with explicit verifier semantics; C — request replacement.

**Consequences:** Binary/canonical: stream ranges exact; cross: each descriptor
has one body; static: function entry begins at offset zero and is verified;
Runtime: invocation behavior depends on accepted bytecode semantics.

**Parser / Serializer / Verifier:** Parser validates mapping/range;
serializer emits non-empty streams; verifier applies ADR-013.

**Recommended option:** A.

**Rationale:** Empty Function streams cannot satisfy meaningful static
verification.

**Remains unresolved:** Unit-only end/fallthrough and Runtime registration.

## 8. Cross-Section structural and semantic decisions

### 8.1 Complete outer Section inventory

| Section | Profile 1.0 presence/support | Classification and authority |
|---|---|---|
| `META` | Required | `MAINTAINER_APPROVED` by ADR-001/ADR-014 |
| `CONS` | Required | `MAINTAINER_APPROVED` as the canonical Section identity under the accepted naming resolution; payload schema remains candidate |
| `SYMB` | Required | Required by the accepted container policy; payload schema remains candidate |
| `CODE` | Required | Required by the accepted container policy; payload schema remains candidate |
| `SIGN` | Required and last | `MAINTAINER_APPROVED` by ADR-001 |
| `FUNC` | Present if and only if Function Streams exist, subject to approval of candidate descriptor/stream mapping | `RECOMMENDED_FOR_APPROVAL`; D-04 coordinates formats but does not approve this exact condition |
| `CLAS` | Unsupported in Profile 1.0 | `RECOMMENDED_FOR_APPROVAL`; do not accept class payloads |
| `EXCP` | Unsupported in Profile 1.0 | `RECOMMENDED_FOR_APPROVAL`; do not accept exception-table payloads |
| `IMPT` | Unsupported in Profile 1.0 | `RECOMMENDED_FOR_APPROVAL`; do not accept import payloads |
| `SMAP` | Optional under accepted container policy | `MAINTAINER_APPROVED` optionality; no payload support is implied |
| Unknown Section IDs | Apply ADR-001 mandatory/optional flag behavior | `MAINTAINER_APPROVED`; no new placement or ordering rule is introduced here |

ADR-001's historical directory spells the constant section `CONST`; the
accepted project naming resolution uses `CONS` as the four-byte outer Section
ID. The inventory above states presence/support only and does not add a new
ordering rule. Each required Section occurs exactly once. ADR-001's physical
directory order, `SIGN`-last rule, duplicate ID rejection, and unknown
mandatory/optional behavior remain authoritative
(`docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85,177-183`;
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:260-261`).

Opcode support is deliberately separate from this Section inventory; see
X-03. Rejection of an unsupported instruction does not add/remove an outer
Section requirement.

### 8.2 Candidate reference matrix

| Source | Reference | Destination / check | Layer | Status |
|---|---|---|---|---|
| Package directory | `META`, `CONS`, `SYMB`, `CODE`, `SIGN`; conditional `FUNC`; optional `SMAP` | Required Sections occur once; FUNC iff Function Streams exist subject to X-01; CLAS/EXCP/IMPT unsupported in Profile 1.0; unknown IDs per ADR-001 | Binary/container | Required outer rules approved; FUNC/support details remain `RECOMMENDED_FOR_APPROVAL` |
| FUNC descriptor | Symbol index | SYMB category 1 | Cross-Section structural | Candidate; `RECOMMENDED_FOR_APPROVAL` |
| FUNC descriptor | `ownerUnitId` | Exactly one CODE Unit | Cross-Section structural | Invariant `MAINTAINER_APPROVED`; field layout candidate |
| FUNC parameter | Default index | In-range CONS record of approved default type | Cross-Section + semantic | Eligibility `UNRESOLVED` |
| FUNC parameter/Slot | Variable symbol index | SYMB category 2 | Cross-Section structural | Candidate; `RECOMMENDED_FOR_APPROVAL` |
| CODE Unit | `sourceSymbolIndex` | SYMB category 3 canonical source path | Cross-Section structural | Field consistency `MAINTAINER_APPROVED`; category grammar candidate |
| CODE Unit Slot | Variable symbol index | SYMB category 2 | Cross-Section structural | Candidate; `RECOMMENDED_FOR_APPROVAL` |
| CODE `CONST` operand | Constant index | In-range CONS ordinal | Static operand validation | ADR-013 opcode rule accepted; serialized index linkage candidate |
| `LOCAL_GET` / `LOCAL_SET` | Local index | Less than owner Unit/Function Slot count | Static semantic | ADR-013 index rule accepted; Unit support candidate |
| `FUNCTION_CALL` | Symbol and descriptor | Exactly one valid function identity/stream and arity range | Static semantic | Resolution subset `UNRESOLVED` |
| CODE Function Stream | Descriptor index | One-to-one FUNC mapping and same owner Unit | Cross-Section structural | D-04 coordination accepted; exact invariant candidate details |
| CODE branch operand | Stream-relative target | Instruction boundary in same Function stream | Static bytecode | ADR-013 branch-boundary behavior is accepted for Function streams; D-06 accepts the stream-relative basis. Unit-specific verifier extensions are not inferred |

`X-01` through `X-03` below are decision cards; the matrix does not promote
the candidate references to accepted rules.

**Decision X-01 — Section presence and cross-Section structural consistency**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Accepted sub-rules preserved:** ADR-001 outer Section policy and accepted
D-06 invariants remain `MAINTAINER_APPROVED`.

**Priority:** `BLOCKS_WIRE_FORMAT_IMPLEMENTATION`

**References:** ADR-001 `docs/architecture/ADR/ADR-001-SPB-HEADER.md:54-85`;
D-04/D-06 at `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:25-27`;
candidate `docs/specs/SPEC-SERIALIZED-CODE.md:588-623,714-770,837-842`.

**Candidate rule:** Follow §8.1's Section inventory: META, CONS, SYMB, CODE,
and SIGN are required; FUNC is conditional on Function Streams, subject to
approval of the candidate mapping contract; CLAS/EXCP/IMPT are unsupported;
SMAP remains optional; unknown Sections follow ADR-001's mandatory/optional
policy.

**Why:** Section presence determines whether references can be resolved and
whether unsupported payloads are accepted.

**Options:** A — approve candidate Profile 1.0 conditions; B — change a
specific conditional/unsupported Section rule; C — request replacement.

**Consequences:** Binary/canonical: fixes required/conditional Section
presence; cross: missing required referenced data rejects; static: unsupported
Section payloads are outside the profile; Runtime: no class/exception/import
execution is implied.

**Parser / Serializer / Verifier:** Parser checks inventory and payload
headers; serializer emits exact required set; verifier validates all included
streams after signature success.

**Recommended option:** A, preserving ADR-001 unknown-optional handling and
not importing placement rules from an unapproved draft.

**Rationale:** Profile support should be explicit and consistent with
implemented validators.

**Remains unresolved:** FUNC presence/mapping approval, minimum Unit count,
float/default policy, and Runtime registration.

**Decision X-03 — Profile 1.0 METHOD_CALL and dynamic callable support**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for Profile 1.0 `METHOD_CALL`
support only. Option B would also require symbol/descriptor/Section decisions
before this opcode could be serialized and validated; unrelated Section
inventory and instruction parsing remain outside this priority.

**References:** ADR-013's opcode table assigns `METHOD_CALL` identifier
`0x11`, operands (method-symbol index, `argc`, call-site mode), stack effect
(`receiver + argc -> 1`), and method-symbol existence validation
(`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74`, specifically
line 71). ADR-013 introduces no SPB serialization or Runtime dispatch
(`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:34-44`) and requires
class/member execution to be rejected until method dispatch and related
semantics have approved executable contracts
(`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:103-107`). The candidate
SYMB schema lists only PHP Function, PHP variable, and canonical source-path
categories (`docs/specs/SPEC-SERIALIZED-CODE.md:176-194`), while its FUNC
descriptor is a Function descriptor using category 1
(`docs/specs/SPEC-SERIALIZED-CODE.md:350-376`). Profile 1.0 currently rejects
CLAS (`docs/specs/SPEC-SERIALIZED-CODE.md:588-623`; X-01 in this package).
Neither source maps the ADR-013 method-symbol index to a serialized SYMB
category, FUNC descriptor, or CLAS member. R-08 proposes
rejecting serialized Profile 1.0 `METHOD_CALL` before CFG verification
(`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:191-193`); R-09 lists
`METHOD_CALL` as unsupported/rejected in its candidate Profile 1.0
(`docs/specs/SPEC-SERIALIZED-CODE.md:769,839-841`). The Decision Package
classifies serialized method support as `UNRESOLVED`
(`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:46`).

**Candidate rule:** Keep opcode existence, operand representation, accepted
Phase 2 stack semantics, symbol-existence validation, complete
descriptor/member validation, serialized Profile 1.0 support, and Runtime
dispatch as distinct scopes, as detailed below.

Phase 2 opcode existence and semantics do not automatically require a
separately defined serialized Profile 1.0 to implement every opcode. A
separately authorized serialized subset may be narrower if its boundary is
explicit and does not silently amend ADR-013's Phase 2 contract. Exclusion is
not approved here. No dynamic callable format or resolution is defined.

| Scope | Evidence and status |
|---|---|
| Opcode existence and identifier | `0x11` is assigned to `METHOD_CALL` in ADR-013 |
| Operand representation | Method-symbol index, `argc`, and call-site mode are defined in ADR-013 |
| Accepted opcode stack semantics | `receiver + argc -> 1` is defined in ADR-013's Phase 2 profile |
| Method-symbol index range | ADR-013 requires the method symbol to exist in its Phase 2 profile; serialized range checking depends on a method-symbol-to-SYMB mapping that is not defined |
| Approved SYMB category | Not defined; candidate categories 1–3 are Function, variable, and source path, with no method category |
| Descriptor/member structural reference | Not defined by the accepted opcode entry or current SYMB/FUNC candidate schemas |
| Descriptor ownership and class relationship | Not defined; ADR-013 bars class/member execution pending executable contracts |
| Static method target resolution | Not defined; no serialized method descriptor or mapping to a CODE stream is established |
| Serialized Profile 1.0 inclusion/exclusion | Unresolved; R-08 and R-09 propose exclusion, but explicit authority for a narrower serialized profile is not present |
| Runtime method dispatch | Not accepted; ADR-013 introduces no Runtime dispatch |

**Why:** Method dispatch and dynamic callable resolution need semantics not
provided by the accepted static Function identity contract.

**Options:** A — exclude `METHOD_CALL` from serialized Profile 1.0 under an
explicit compatible profile decision, and reject dynamic callable forms; B —
retain it and specify complete static reference, descriptor/member, and
Runtime contracts; C — request a different explicit profile boundary. No
option is selected here; none changes ADR-013 by implication.

**Option dependencies and layer effects:**

- **A — exclude:** SYMB categories and CLAS support do not change; CLAS
  remains unsupported under X-01. FUNC/CODE layout is unchanged. Decoder and
  verifier reject `METHOD_CALL` as unsupported before CFG validation.
  Runtime method dispatch and dynamic callable support remain absent.
- **B — retain:** The method-symbol representation and canonical reference
  must first be decided; do not assume category 1, 2, or 3 means a method.
  If the representation requires class/member descriptors, CLAS support and
  its payload/reference contract must also be decided because X-01 currently
  excludes CLAS. Existing FUNC descriptors describe Functions, not methods;
  any mapping to FUNC/CODE targets, ownership, and arity requires an explicit
  contract. Decoder and verifier cannot validate category, descriptor,
  ownership, or static target resolution until those rules exist. Runtime
  execution additionally requires an approved executable dispatch contract.
- **C — another boundary:** State explicitly whether the selected boundary
  excludes the opcode as in A or retains it as in B; the corresponding
  dependencies apply. No support follows from the alternative label alone.

S-01 is relevant if a method reference uses SYMB. S-02/F-03/F-07/X-02 are
relevant only if a later decision maps method identities to Function
identities/descriptors and their call rules. S-05 is relevant only if method
name resolution is defined to reuse its namespace/import subset. S-03 has no
established relationship to method identity; category 2 is for variables.
ADR-013 does not establish any of these mappings. Option B may therefore
require separate future decisions for method-symbol representation,
descriptor/member mapping, and CLAS support if needed. No new decision IDs
are introduced here.

**Consequences:** Binary/canonical: no Section layout change; cross-Section:
Option A leaves FUNC/SYMB/CODE unchanged; Option B requires the additional
symbol and any descriptor/Section contracts above; static: A rejects this
opcode while other supported opcodes remain independently governed; Runtime:
no dispatch is added unless a separate executable contract is approved.

**Parser / Serializer / Verifier:** Under A, decoder/verifier reject this
unsupported instruction before CFG validation and serializer emits none.
Under B, decoding, serialized symbol/category checks, descriptor resolution,
and static target validation require the separately approved contracts above.

**Recommended option:** A for serialized Profile 1.0, conditional on explicit
authority compatible with ADR-013; this is not approved.

**Rationale:** Keeps the static call graph explicit without inventing method
or dynamic-call semantics.

**Remains unresolved:** Whether serialized Profile 1.0 is explicitly narrower
than ADR-013's accepted Phase 2 opcode profile, or instead retains
`METHOD_CALL` with complete static and Runtime semantics. Dynamic callable
support remains excluded from the defined candidate format.

**Decision X-02 — Static references, cross-Unit calls, and call arity**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**References:** Candidate
`docs/specs/SPEC-SERIALIZED-CODE.md:698-770,837-842`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:41-45,127-141`.

**Candidate rule:** Every static Function Call resolves to exactly one valid
descriptor and stream; require
`minimumRequiredArity <= argc <= totalParameterCount`; unresolved/duplicate
identities reject. Cross-Unit references are in the open registration/call
contract. The proposed 256 `argc` limit applies only if approved.

**Why:** A byte-valid CODE operand is not a valid static call until it resolves
to one target and its signature.

**Options:** A — allow cross-Unit static calls if exactly one canonical
descriptor resolves; B — restrict calls to the same Unit; C — request a
different explicit link model.

**Consequences:** Binary/canonical: no byte layout change; cross: target owner
and stream must agree; static: A enables package-wide linking, B narrows
compilation; Runtime: registration timing can remain separate if target
identity is statically fixed.

**Parser / Serializer / Verifier:** Parser checks references; serializer
emits approved symbol/index; verifier resolves exactly one target and checks
arity.

**Recommended option:** A, paired with duplicate descriptor rejection and a
defined namespace/import subset.

**Rationale:** D-01 permits multiple Units; disallowing cross-Unit calls
without a distinct product rule would unnecessarily isolate them.

**Remains unresolved:** Registration activation/conditional declaration and
unapproved 256 cap.

## 9. Verifier decisions tied to serialized CODE

### 9.1 Accepted ADR-013 behavior to preserve

| Rule | Classification | Consequence |
|---|---|---|
| Function entry stack height is zero | `MAINTAINER_APPROVED` | Start each Function stream at offset zero with height zero. |
| Reachable Function fallthrough beyond its code range rejects | `MAINTAINER_APPROVED` | Do not accept implicit Function termination. |
| HALT is Unit-only | `MAINTAINER_APPROVED` | Reject HALT in Function streams. |
| Function-stream branch targets are instruction boundaries | `MAINTAINER_APPROVED` | Keep Function branches within their containing Function stream. A target into operand bytes is invalid as a derived consequence of the accepted opcode-plus-operands encoding; this does not establish Unit branch semantics. |
| CFG join heights must match; terminal instructions have no successors | `MAINTAINER_APPROVED` | Preserve accepted stack/control-flow behavior. |

References: `docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74,118-133`;
R-09 branch framing is a serialized candidate at
`docs/specs/SPEC-SERIALIZED-CODE.md:625-669,714-753`.

### 9.2 Open verifier semantics

An opcode stack effect specifies how many top values the instruction
consumes/produces. A terminal pre-stack height is the absolute verifier height
immediately before that opcode executes. Residual values are values below the
opcode's required operands that would remain at termination. None of these
static stack facts determines whether a Runtime value is a Throwable; that
type check is separately addressed by V-04.

**Decision V-01 — Initial Unit stack height**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**References:** R-09 `docs/specs/SPEC-SERIALIZED-CODE.md:643,670-696,772-824`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:43,93-108`.

**Candidate rule:** Start Unit verification at byte offset zero. The initial
Unit stack height remains undecided; the candidate recommendation is zero.
This does not inherit ADR-013's accepted Function entry height.

**Why:** Unit underflow validity depends on an independently chosen root
height.

**Options:** A — initial height zero; B — specify a different exact Unit
initial height; C — request another explicit Unit entry rule.

**Consequences:** Binary/canonical: no layout change; cross: each Unit remains
independent; static: determines initial underflow checks; Runtime: Unit
execution semantics remain separate.

**Parser / Serializer / Verifier:** Parser only establishes stream
boundaries; serializer is unaffected; verifier uses the selected Unit root
height.

**Recommended option:** A, without implying any Unit termination policy.

**Rationale:** A zero root is a simple candidate but remains distinct from
the accepted zero Function root.

**Remains unresolved:** Unit end behavior (V-05), normal completion stack
height (V-06), minimum Unit count (K-03), and Entry Selection.

**Decision V-05 — Reachable Unit fallthrough to exclusive stream end**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**References:** ADR-013 does not settle Unit termination
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:118-133`; candidate Unit
range `docs/specs/SPEC-SERIALIZED-CODE.md:670-696,772-824`.

**Candidate rule:** Decide what happens when reachable Unit control flow
advances to the exclusive end of its stream. This does not decide whether an
empty stream is permitted (K-05), or the final stack height (V-06).

**Why:** ADR-013's Function fallthrough rejection must not be extended to
Units without approval.

**Options:** A — reachable fallthrough to Unit end is normal completion;
B — it is invalid and Units must terminate explicitly with Unit-only HALT;
C — specify another Unit-specific end rule.

**Consequences:** Binary/canonical: none; cross: none; static: A accepts
reachable exclusive-end fallthrough and B rejects it; Runtime: normal Unit
completion remains distinct from HALT execution.

**Parser / Serializer / Verifier:** Parser only bounds the stream; serializer
does not imply a terminator; verifier applies the selected fallthrough rule.

**Recommended option:** A, only if approved as a distinct normal-completion
rule and paired with an explicit V-06 final-height decision.

**Rationale:** It avoids requiring an invented Unit terminator while
preserving the distinction between end-of-stream and HALT.

**Remains unresolved:** V-06 final stack height; no Function fallthrough rule
is transferred to Units.

**Decision V-06 — Final stack height at normal Unit completion**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION`

**References:** ADR-013 defines Function behavior but not Unit completion
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:118-133`; candidate
Unit-flow rules `docs/specs/SPEC-SERIALIZED-CODE.md:670-696,772-824`.

**Candidate rule:** If V-05 selects normal completion by reaching the
exclusive Unit stream end, separately decide the required final stack height.
Normal completion is not equivalent to HALT.

**Why:** Reachability to the stream end does not specify whether values may
remain on the Unit stack.

**Options:** A — require final height zero; B — permit any nonnegative final
height; C — specify another exact permitted height/set. This decision applies
only to normal Unit completion, not HALT.

**Consequences:** Binary/canonical: none; cross: none; static: defines valid
normal-end states; Runtime: leftover values' execution meaning remains
separate.

**Parser / Serializer / Verifier:** Parser is unaffected; serializer follows
V-05; verifier checks the selected final height only on normal Unit end.

**Recommended option:** A, subject to maintainer approval.

**Rationale:** Requiring an empty stack gives normal completion a bounded,
explicit condition without treating it as HALT.

**Remains unresolved:** The selected height and compatibility with intended
Top-Level semantics.

**Decision V-02 — RETURN allowed owner kinds**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for RETURN ownership only.

**References:** ADR-013 stack and terminal rules
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74,118-133`;
candidate opcode rules `docs/specs/SPEC-SERIALIZED-CODE.md:645-669`.

**Candidate rule:** Decide whether RETURN may occur in Function Streams only,
in both Function Streams and Units, or under another exact owner rule.

**Stack distinction:** ADR-013 defines RETURN flag 0 as `0 -> terminal` and
flag 1 as `1 -> terminal`; those are opcode effects, not owner or absolute
pre-terminal-height rules. V-07 and V-08 separately decide the permitted
absolute height and residual values for each flag.

**Why:** The RETURN stack effect does not establish which stream kinds may own
the opcode.

**Options:** A — Function Streams only; B — Function Streams and Units; C —
specify another explicit owner set.

**Consequences:** Binary/canonical: no layout change; cross: owner kind is
known from CODE; static: verifier accepts/rejects RETURN by owner; Runtime:
return delivery remains separate.

**Parser / Serializer / Verifier:** Parser decodes the opcode; serializer
emits it only in approved owners; verifier enforces the selected owner set.

**Recommended option:** A, as a distinct Function/Unit contract, subject to
approval.

**Rationale:** Avoids silently extending Function return behavior to Units.

**Remains unresolved:** Owner set; V-07/V-08 exact pre-stack heights and
whether lower residual values may remain.

**Decision V-07 — RETURN without value: pre-terminal stack height**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for value-less RETURN terminal
verification only.

**References:** RETURN flag 0 stack effect
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74`;
serialized flag `docs/specs/SPEC-SERIALIZED-CODE.md:645-669`.

**Candidate rule:** Flag 0 has opcode stack effect `0 -> terminal`; this
describes no pop and a minimum operand requirement of zero, not the permitted
absolute pre-terminal height. The owner kind is selected separately by V-02.

**Why:** The stack effect alone cannot decide whether unrelated values may
precede a value-less RETURN.

**Options:** A — require absolute pre-terminal height exactly zero, allowing
no residual values; B — permit any absolute height `>= 0`, explicitly
allowing residual values; C — define another exact permitted height/set and
state whether it permits residual values.

**Consequences:** Binary/canonical: none; cross: V-02 owner set applies;
static: selected exact height is validated; Runtime: return value behavior is
not decided here.

**Parser / Serializer / Verifier:** Parser checks flag encoding; serializer
preserves the flag; verifier checks the selected pre-height.

**Recommended option:** A, without treating it as approved.

**Rationale:** Requires no unrelated residual stack values for a
value-less return.

**Remains unresolved:** Exact permitted height and residual-value policy.

**Decision V-08 — RETURN with value: pre-terminal stack height**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for value-return terminal
verification only.

**References:** RETURN flag 1 stack effect
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74`;
serialized flag `docs/specs/SPEC-SERIALIZED-CODE.md:645-669`.

**Candidate rule:** Flag 1 has opcode stack effect `1 -> terminal`; its
minimum operand requirement is one, but the permitted absolute pre-terminal
height is not specified. The owner kind is selected separately by V-02.

**Why:** Consuming one return value does not decide whether lower unrelated
values may remain.

**Options:** A — require absolute pre-terminal height exactly one, allowing
no lower residual values; B — permit any absolute height `>= 1`, explicitly
allowing lower residual values; C — define another exact permitted height/set
and state whether it permits residual values.

**Consequences:** Binary/canonical: none; cross: V-02 owner set applies;
static: minimum and exact height are independently checked; Runtime: return
delivery is separate.

**Parser / Serializer / Verifier:** Parser checks flag encoding; serializer
preserves it; verifier checks the selected pre-height and consumed value.

**Recommended option:** A, without treating it as approved.

**Rationale:** Makes the top value unambiguously the only pre-terminal stack
value.

**Remains unresolved:** Exact permitted height and residual-value policy.

**Decision V-09 — THROW allowed owner kinds**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for THROW ownership only.

**References:** THROW stack effect
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74`;
serialized opcode `docs/specs/SPEC-SERIALIZED-CODE.md:645-669`.

**Candidate rule:** Decide whether THROW is Unit-only, Function-only, or
permitted in both owner kinds.

**Stack distinction:** ADR-013 gives THROW stack effect `1 -> terminal` and
therefore a minimum operand requirement of one. This does not decide the
absolute pre-terminal height or residual values; those are V-10. Runtime
Throwable type checking remains V-04.

**Why:** Its `1 -> terminal` stack effect does not establish ownership.

**Options:** A — Unit-only; B — Function-only; C — both Unit and Function
Streams; D — specify another exact owner set.

**Consequences:** Binary/canonical: no layout change; cross: owner kind is
known; static: verifier applies the selected set; Runtime: thrown-value
handling is separate.

**Parser / Serializer / Verifier:** Parser decodes THROW; serializer emits it
only in approved owners; verifier enforces owner and stack rules.

**Recommended option:** C only if both stream contracts explicitly allow
throwing; no owner choice is made here.

**Rationale:** The accepted opcode inventory does not settle the Unit versus
Function ownership contract.

**Remains unresolved:** Owner set; V-10 exact pre-height/residual policy; and
Runtime type checking.

**Decision V-10 — THROW pre-terminal stack height**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for THROW terminal stack validation
only; Runtime Throwable type checking is V-04.

**References:** THROW `1 -> terminal` stack effect
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74`;
`docs/specs/SPEC-SERIALIZED-CODE.md:645-669`.

**Candidate rule:** THROW has stack effect `1 -> terminal` and minimum operand
requirement one. Its exact permitted absolute pre-terminal height and whether
lower residual values may remain are separate unresolved choices. The owner
kind is selected by V-09.

**Why:** Opcode stack effect neither constrains lower values nor determines
Runtime type.

**Options:** A — require absolute pre-terminal height exactly one, allowing
no lower residual values; B — permit any absolute height `>= 1`, explicitly
allowing lower residual values; C — define another exact permitted height/set
and state whether it permits residual values.

**Consequences:** Binary/canonical: none; cross: V-09 owner set applies;
static: stack height only; Runtime: actual Throwable type checking remains
separate under V-04.

**Parser / Serializer / Verifier:** Parser decodes the opcode; serializer
emits no type tag; static verifier checks height/owner only.

**Recommended option:** A, without treating it as approved.

**Rationale:** Option A excludes unrelated stack values; Option B explicitly
permits them. Neither is selected here.

**Remains unresolved:** Exact height/residual policy and Runtime Throwable
type checking.

**Decision V-11 — HALT pre-terminal stack height**

**Current classification:** `UNRESOLVED`

**Priority:** `BLOCKS_STATIC_VALIDATION` for HALT terminal stack validation
only; HALT remains Unit-only under ADR-013.

**References:** HALT ownership/effect
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:48-74`;
serialized opcode `docs/specs/SPEC-SERIALIZED-CODE.md:645-669`.

**Candidate rule:** HALT has effect `0 -> terminal`, minimum operand
requirement zero, and is Unit-only under ADR-013. The opcode effect does not
set the exact absolute pre-terminal height or residual-value policy.

**Why:** A zero-pop terminal can still be reached with values unless the
verifier imposes a separate height condition.

**Options:** A — require absolute pre-terminal height exactly zero, allowing
no residual values; B — permit any absolute height `>= 0`, explicitly
allowing residual values; C — define another exact permitted height/set and
state whether it permits residual values.

**Consequences:** Binary/canonical: none; cross: owner kind is already
accepted; static: selected height governs terminal validity; Runtime:
termination is distinct from normal Unit end.

**Parser / Serializer / Verifier:** Parser decodes HALT; serializer emits it
only in Units; verifier checks the selected pre-height.

**Recommended option:** A, without treating it as approved.

**Rationale:** It makes a halted Unit leave no unrelated values for later
execution semantics to interpret.

**Remains unresolved:** Exact HALT pre-height and its residual-value policy.

**Decision V-03 — Accepted Function branch and verifier rules**

**Current classification:** `MAINTAINER_APPROVED`

**Accepted sub-rules preserved:** The explicitly accepted rules and their
provenance appear below. The operand-byte row is a logical consequence, not a
separately approved rule. V-03 does not include unreachable-instruction
rejection, the exclusive-end target prohibition, or extend Function
root/fallthrough rules to Units.

**Priority:** `INFORMATIONAL`

**References:** `docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md`:
instruction offsets and operand encoding `34-43`; opcode table `48-74`;
verifier rejection rules `118-129`; Function roots and CFG joins `131-133`.
D-06 stream-relative branch basis:
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:27`.

| Sub-rule | Provenance / exact source | Scope |
|---|---|---|
| Branch offsets are relative to the containing Function code stream; targets must be instruction boundaries | ADR-013 `39-43,68-69,118-124` | Function bytecode; no package-global or cross-Function target |
| Instruction decoding uses one opcode byte and its specified operands; malformed operands reject | ADR-013 `34-43,48-74,118-124` | Accepted Phase 2 instruction profile |
| Stack underflow rejects | ADR-013 `118-129` | Accepted Function verifier behavior |
| CFG join heights must match | ADR-013 `131-133` | Accepted Function verifier behavior |
| Terminal opcodes have no successors | ADR-013 `131-133` | Accepted terminal CFG behavior; unresolved terminal pre-heights remain V-02/V-07–V-11 |
| Reachable fallthrough beyond a Function code range rejects | ADR-013 `118-129` | Function only |
| Function entry stack height is zero | ADR-013 `131-133` | Function only |
| HALT is Unit-only | ADR-013 `74,118-129` | Accepted opcode-owner restriction |
| A branch target into an operand byte is invalid | Derived from ADR-013's instruction-boundary requirement and opcode-plus-operands encoding (`34-43,68-69`) | Logical consequence for Function streams, not a separately approved rule; no Unit extension is implied |

The approved D-06 stream-relative branch basis is not an approval of the
candidate CODE table order or cursor equations. ADR-013's branch-boundary and
verifier rules here apply to Function streams; V-03 does not establish Unit
initial height, Unit branch validation, Unit fallthrough, or Unit terminal
stack rules. Unreachable-instruction rejection remains the independent
decision V-13. Rejecting an exclusive-end Function target follows from
accepted Function-stream boundaries; V-14 addresses only the Unit-stream
extension.

**Why:** Preserve the accepted Function verifier contract. The operand-byte
consequence follows from its instruction encoding; V-13 remains an
independent reachability decision, while V-14 concerns the unresolved Unit
branch-boundary extension.

**Options:** A — preserve as written; B — no amendment proposed here; any
change needs a separate ADR/specification decision.

**Consequences:** Binary/canonical: D-06 fixes the stream-relative branch
basis; cross: ADR-013 confines accepted Function branches to their containing
Function stream; static: the listed verifier rules are accepted; Runtime:
validity is not a sandbox.

**Parser / Serializer / Verifier:** Parser decodes the accepted operands;
serializer uses the accepted Function-stream branch basis; verifier applies
the listed ADR-013 rules to the Function profile without extending unresolved
Unit rules.

**Recommended option:** A.

**Rationale:** Preserve accepted behavior and avoid extending it to Unit
fallthrough.

**Remains unresolved:** Unreachable-instruction policy (V-13), the Unit-only
exclusive-end branch-target policy (V-14), other Unit-specific verification
extensions, and the open terminal pre-stack decisions.

**Decision V-13 — Unreachable instruction rejection**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_STATIC_VALIDATION` for the unreachable-instruction
policy only; it does not change parsing or accepted reachable CFG rules.

**References:** R-09 candidate rule `docs/specs/SPEC-SERIALIZED-CODE.md:640-641,684`;
it is not listed among ADR-013's verifier rejection requirements
`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:118-129`.

**Candidate rule:** The candidate requires rejecting every unreachable
instruction within each independently verified stream. ADR-013's accepted
verifier contract does not explicitly require that rule.

**Why:** Reachability rejection determines whether otherwise well-formed dead
code is valid; it is independent of branch encoding and join-height validity.

**Options:** A — reject any decoded instruction not reachable from the
selected stream root; B — permit unreachable instructions if each still
passes decoding, bounds, and applicable operand validation; C — specify a
different explicit dead-code rule.

**Consequences:** Binary/canonical: no byte-layout change; cross: none;
static: A rejects dead instructions while B validates them without requiring
reachability; Runtime: execution of unreachable instructions is not implied.

**Parser / Serializer / Verifier:** Parser can decode all bytes under either
option; serializer emits only code accepted by the selected rule; verifier
performs a reachability check only under A.

**Recommended option:** A, consistent with the R-09 candidate, but it remains
`RECOMMENDED_FOR_APPROVAL`.

**Rationale:** Rejecting dead code gives one static policy for every stream,
but ADR-013 does not already approve it.

**Remains unresolved:** Whether Profile 1.0 rejects or permits decoded
unreachable instructions in Unit and Function streams.

**Decision V-14 — Unit branch-target boundary policy**

**Current classification:** `RECOMMENDED_FOR_APPROVAL`

**Priority:** `BLOCKS_STATIC_VALIDATION` for the complete Unit-stream
branch-target policy only; Function-stream validation remains governed by
ADR-013.

**References:** ADR-013 requires Function branch targets to be instruction
boundaries within the Function code stream and defines instructions as an
opcode followed by its operands
(`docs/architecture/ADR/ADR-013-BYTECODE-PROFILE.md:34-43,68-69,89-92`).
For Function streams, branch targets must be instruction boundaries within
that Function stream; instructions begin with an opcode and are followed by
their operands. Operand-byte and exclusive-end rejection therefore follow
from the accepted Function rules and are not separate votes. R-09's
candidate defines opcode-start boundaries, operand-byte rejection,
exclusive-end rejection, and same-owner-stream confinement for serialized
streams (`docs/specs/SPEC-SERIALIZED-CODE.md:632-643`); ADR-013 does not
establish any of those branch-validation rules for Units.

**Candidate rule:** V-14 decides the complete Unit branch-target set:
whether a target must be an opcode start, whether operand-byte targets
reject, whether the exclusive Unit-stream end is permitted, and whether a
target must remain within that same Unit stream. Each is a Unit-profile
proposal, not an accepted consequence of Function rules. This is distinct
from Unit fallthrough at the end (V-05) and unreachable-instruction
rejection (V-13).

**Why:** Without an accepted Unit branch-boundary contract, deciding only
the end cursor would leave the validity of operand-byte and cross-stream
targets implicit.

**Options:** A — require every target to name an opcode start within the
same Unit stream; operand-byte, other-stream, and exclusive-end targets
reject. B — require opcode starts within the same Unit stream, but permit
the exclusive end only under an explicit Unit completion contract; operand
bytes and other streams still reject. C — specify another complete Unit
target set, explicitly stating whether targets must be opcode starts,
whether operand-byte targets reject, how the exclusive end is treated, and
whether targets may leave the Unit stream. Function-stream behavior is not
being put to a vote.

**Consequences:** Binary/canonical: no byte-layout change; cross: selected
same-Unit or alternate target scope is explicit; static: verifier applies
the selected opcode/operand/end boundary; Runtime: permitting the exclusive
end does not imply HALT or Runtime entry behavior.

**Parser / Serializer / Verifier:** Parser decodes the target operand;
serializer emits only targets allowed by the selected Unit policy; verifier
checks opcode-start, operand-byte, stream-confinement, and end-target rules
selected for Units before CFG completion checks.

**Recommended option:** A, consistent with the R-09 candidate; it remains
`RECOMMENDED_FOR_APPROVAL`.

**Rationale:** The complete Unit target set is independently answerable
without changing the accepted Function rules.

**Remains unresolved:** Unit opcode-start requirements, operand-byte target
rejection, same-Unit-stream confinement, exclusive-end handling, and any
Unit completion semantics required if the exclusive end is permitted.

**Decision V-04 — Static versus Runtime Throwable validation**

**Current classification:** `DEFERRED`

**Separate unresolved static decisions:** THROW ownership and pre-stack
height are covered by V-09/V-10; they are not deferred by this card.

**Priority:** `CAN_BE_DEFERRED_TO_RUNTIME`

**References:** R-09
`docs/specs/SPEC-SERIALIZED-CODE.md:658-669`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:203-226`.

**Candidate rule:** Static verification checks THROW's stack effect only; no
static Throwable type system is defined. Runtime Throwable-type checking is
separate.

**Why:** Type identity needs runtime value semantics, but opcode stack shape
does not.

**Options:** A — defer type check, while deciding static owner/stack rules;
B — add an explicit static type system in a separate profile change.

**Consequences:** Binary/canonical: none; cross: none; static: validates
height/ownership only; Runtime: A needs runtime type failure behavior.

**Parser / Serializer / Verifier:** Parser unaffected; serializer encodes
THROW opcode; static verifier checks height; Runtime checks actual value type
only if authorized.

**Recommended option:** A.

**Rationale:** Avoids inventing types in the serialized format.

**Remains unresolved:** THROW ownership and required terminal stack height.

## 10. Static validation and Runtime scope split

### 10.1 Candidate split for maintainer decision

| Concern | Phase 3 static/package layer can validate | Runtime-only question | Status / priority |
|---|---|---|---|
| Entry flag | Flag encoding, reserved bits, unit identity, eligibility metadata | Which eligible Unit is executed; who selects ID; behavior with zero/multiple eligible Units | `UNRESOLVED` / `CAN_BE_DEFERRED_TO_RUNTIME` |
| Function identity | Canonical SYMB identity, FUNC descriptor uniqueness, descriptor/stream mapping | When declarations become active; activation under conditional declarations | Static identity candidate; registration `UNRESOLVED` |
| Static calls | Symbol-to-descriptor-to-stream resolution, owner mapping, static arity | Runtime invocation, scope lifetime, exception propagation | `UNRESOLVED` / `BLOCKS_STATIC_VALIDATION` for link rules |
| Serialization order | Canonical byte order and stable indexes | Whether Unit serialization order has runtime registration meaning | Candidate order is wire-level; runtime effect `UNRESOLVED` |
| Unit source identity | Path syntax, uniqueness, deterministic Unit ID | Opening/resolving a host file | Candidate package identity; filesystem lookup is not implied |

R-09 says verifier coverage is independent of Entry Selection, but the
Decision Package still lists Entry Selection and Function Registration before
serializer/parser implementation. Therefore the proposed split below is a
maintainer choice, not a conclusion already approved.

**Decision R-01 — Entry Selection contract boundary**

**Current classification:** `UNRESOLVED`

**Priority:** `CAN_BE_DEFERRED_TO_RUNTIME`

**References:** R-09
`docs/specs/SPEC-SERIALIZED-CODE.md:672-688,787-795`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:40,115-125`.

**Open cases:** no eligible Unit; multiple eligible Units; selecting a
non-entry-eligible Unit internally; authority to select a Unit ID.

**Why:** These govern execution selection, not decoding/verification of every
Unit stream.

**Options:** A — defer selection policy while Phase 3 validates all Unit
streams and entry flags; B — require a loader/selector contract before parser
work; C — request a different boundary.

**Consequences:** Binary/canonical: entry flag still parsed; cross: no
selection required to validate owner references; static: all streams checked
regardless; Runtime: selection must be specified before execution.

**Parser / Serializer / Verifier:** Parser/serializer preserve eligibility;
verifier covers all streams and does not pick one; Runtime loader selects.

**Recommended option:** A, subject to maintainer confirmation that the Phase
3 parser does not expose a selection API.

**Rationale:** Separates package validity from program execution.

**Remains unresolved:** All four selection cases and implementation gate
interpretation.

**Decision R-02 — Function Registration versus static linking**

**Current classification:** `UNRESOLVED`

**Priority:** `CAN_BE_DEFERRED_TO_RUNTIME` for registration timing; static
linking is separately covered by X-02 (`BLOCKS_STATIC_VALIDATION`).

**References:** R-09
`docs/specs/SPEC-SERIALIZED-CODE.md:825-835`;
Decision Package `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:41,127-141`.

**Open contract:** package-eager versus Unit-initialized registration;
runtime duplicate-declaration/name-collision handling (distinct from F-07's
structural descriptor uniqueness); cross-Unit calls; conditional
declarations; and whether Unit serialization order affects registration.

**Why:** Static call target resolution must be settled for cross-Unit calls;
registration activation/timing need not necessarily alter bytes or static
target identity.

**Options:** A — static-link unique descriptors package-wide, defer runtime
activation/timing; B — require registration contract before any cross-Unit
call is valid; C — request replacement linkage/registration model.

**Consequences:** Binary/canonical: none if IDs remain stable; cross: A checks
all descriptor/owner mappings; static: A supports deterministic call
resolution; Runtime: registration policy still needed before execution.

**Parser / Serializer / Verifier:** Parser validates identity graph;
serializer emits unique references; verifier statically links approved calls;
Runtime activates declarations under a separately approved policy.

**Recommended option:** A, while obtaining an explicit maintainer decision
before implementation.

**Rationale:** Separates static package integrity from dynamic declaration
activation without assuming package-eager behavior.

**Remains unresolved:** Registration timing, conditional declaration
semantics, collisions, and serialization-order effects.

## 11. Benchmark evidence and resource limits

The accepted maximum complete CODE Section size is 16 MiB under D-05; this
means **at most 16 MiB**, not that every CODE Section is padded to that size.
No other proposed cap is approved. Every unapproved numeric cap remains
`RECOMMENDED_FOR_APPROVAL`; the verifier equations below remain
`DERIVED_BOUND`, not independent numeric caps. U32 representability does not
approve a semantic limit, and none of these limits defines Runtime execution,
recursion, dynamic allocation, memory growth, or native-call budgets.

### 11.1 Exact benchmark workloads required by R-08

R-08 explicitly requires benchmarking these workloads (`docs/specs/SPEC-BYTECODE-RESOURCE-LIMITS.md:299-311`):

- 1,000,000 linear instructions.
- 262,144 branches per package.
- 1,000,000 package instruction boundaries and derived accepted-state
  coverage.
- Worklist insertion and processing workloads derived from `I`.
- Worst-case 4,096 Units and 4,096 Functions.
- Worst-case 262,144 aggregate Local Slots.

Record PHP 8.0–8.5 64-bit elapsed time, peak memory, and validation work. These
measurements characterize performance at the selected workloads; they do not
automatically approve any proposed validity threshold. R-08's separate
maximum/maximum-plus-one test cases are validation tests, not additional
benchmark workloads unless explicitly selected as such. No benchmark was run
for this decision package.

### 11.2 Proposed caps and relationship to benchmark workloads

The `R-08 workload relation` column distinguishes an explicitly named
benchmark workload from a proposed cap that R-08 does not require to have its
own independent benchmark run. An indirect relationship is not approval.

| Proposed limit or bound | Candidate value | Main effect | Classification | R-08 workload relation |
|---|---:|---|---|---|
| Units | 4,096 | CODE descriptor count / parser tables | `RECOMMENDED_FOR_APPROVAL` | Explicit worst-case 4,096 Units, combined with Functions |
| Functions | 4,096 | FUNC/CODE descriptor count | `RECOMMENDED_FOR_APPROVAL` | Explicit worst-case 4,096 Functions, combined with Units |
| Unit Slots per Unit | 4,096 | Unit table and local-index bounds | `RECOMMENDED_FOR_APPROVAL` | No separate per-Unit benchmark required; aggregate Slots workload may exercise it |
| Function Slots per Function | 4,096 | FUNC table and local-index bounds | `RECOMMENDED_FOR_APPROVAL` | No separate per-Function benchmark required; aggregate Slots workload may exercise it |
| Aggregate Slots | 262,144 | Cross-Section memory/validation | `RECOMMENDED_FOR_APPROVAL` | Explicit worst-case aggregate Local Slots workload |
| Parameters per Function | 256 | Descriptor validity and call arity | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Function Call `argc` | 256 | Call-site arity validity | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Aggregate parameter records | 65,536 | FUNC table size | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Constant count | 65,536 | CONS count and record area | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Aggregate constant payload bytes | 16 MiB | CONS parser payload memory | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Individual string payload | 1 MiB | Per-record allocation | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Symbol count | 65,536 | SYMB table count | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Symbol name length | 255 bytes | Identity and record parsing | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Aggregate symbol record area | 8 MiB | SYMB record parsing | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Unit stream bytes | 1 MiB | Decoder/verifier work | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Function stream bytes | 1 MiB | Decoder/verifier work | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Instructions per Unit / Function | 262,144 each | Static verifier work | `RECOMMENDED_FOR_APPROVAL` | Not the same as the explicit package branch workload |
| Instructions per package `I` | 1,000,000 | Worklist/state bound | `RECOMMENDED_FOR_APPROVAL` | Explicit linear-instruction and instruction-boundary workloads |
| Branch-target uses | 262,144 | Target tracking | `RECOMMENDED_FOR_APPROVAL` | Explicit 262,144 branches per package |
| Static stack depth | 1,024 values | Stack-height validation budget | `RECOMMENDED_FOR_APPROVAL` | No distinct benchmark workload named |
| Unique states | `<= I` | Derived verifier state bound | `DERIVED_BOUND` | Relation exercised by accepted-state coverage at `I`; not an independent cap |
| Worklist insertions | `== acceptedStateCount` on complete processing | One insertion per accepted state | `DERIVED_BOUND` | R-08 explicitly benchmarks insertion/processing workloads derived from `I` |
| Successor edge attempts | `<= 2I` | At most two candidate successors per instruction | `DERIVED_BOUND` | Accounting relationship for verifier workloads; not an independent cap |
| Successful processing steps | `== acceptedStateCount` | One successful processing step per accepted state | `DERIVED_BOUND` | R-08 explicitly benchmarks insertion/processing workloads derived from `I` |
| Complete CODE Section maximum | 16 MiB | Total serialized CODE bytes | `MAINTAINER_APPROVED` | Accepted D-05 maximum; not reopened |

Derived equations must not be promoted to independent maintainer-approved
numeric limits. `acceptedStateCount <= I`,
`worklistInsertions == acceptedStateCount` after complete insertion, successful
`processingStepCount == acceptedStateCount`, and
`successorEdgeAttempts <= 2I` describe verifier accounting under the selected
algorithm; an early failure may process fewer states. The approved CODE-size
maximum remains unchanged.

## 12. Individually answerable decision register

Every card cites its candidate text and any applicable accepted authority or
status. Where no accepted rule covers a proposal, the card identifies it only
as a candidate or unresolved question. R-09 Revision 1.8 citations identify
candidate text only; they do not promote candidate rules. D-01–D-06 remain grounded in
`docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md:18-27`.

The priority category applies to complete Profile 1.0 conformance for the
decision's named component or feature, not to unrelated functionality.
In particular, C-05–C-07 block canonical conformance for their specified
float cases only when C-03 includes Float64 and C-05 enables Float64 values;
they do not block CONS framing or parsing other constant types. The same
scope limitation is stated in each affected card.

| ID | Topic | Primary classification | Priority |
|---|---|---|---|
| C-01 | CONS framing and exact lengths | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-02 | Empty CONS representation | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-03 | CONS type inventory, Float64 presence, and raw strings | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-04 | CONS ordering and duplicate encoded records | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-05 | Basic Float64 support and signed zero, conditional on C-03 | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-06 | Positive/negative infinity, conditional on C-03/C-05 | `UNRESOLVED` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-07 | NaN, conditional on C-03/C-05 | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| C-08 | Pool expressiveness/default eligibility relationship | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| C-09 | Duplicate semantic constants in compiler pool | `UNRESOLVED` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| S-01 | SYMB framing and empty pool | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| S-02 | Function symbol identity | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| S-03 | Variable symbol identity | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| S-04 | Source path / Unit ID derivation | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| S-05 | Namespace/import subset | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| F-01 | FUNC layout and exact length | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| F-02 | FUNC/stream presence and mapping | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| F-03 | Descriptor symbol/owner identity | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_STATIC_VALIDATION` |
| F-04 | Parameter records and sentinel | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| F-05 | Exact default-eligible constant types | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| F-06 | Slot mapping | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_STATIC_VALIDATION` |
| F-07 | Duplicate FUNC descriptor identity | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_STATIC_VALIDATION` |
| K-01 | CODE layout and exact length | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| K-02 | Unit IDs/source/entry flag | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| K-03 | Minimum Unit count / zero-Unit validity | `UNRESOLVED` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| K-04 | Function Stream records | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| K-05 | Zero-length Unit stream permission | `UNRESOLVED` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| X-01 | Section inventory/presence | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_WIRE_FORMAT_IMPLEMENTATION` |
| X-02 | Static call resolution/arity | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| X-03 | METHOD_CALL/dynamic callable support | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-01 | Initial Unit stack height | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-02 | RETURN owner kinds | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-03 | Accepted Function branch/verifier rules | `MAINTAINER_APPROVED` | `INFORMATIONAL` |
| V-04 | Runtime Throwable type checking | `DEFERRED` | `CAN_BE_DEFERRED_TO_RUNTIME` |
| V-05 | Reachable Unit fallthrough/end | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-06 | Final stack at normal Unit completion | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-07 | RETURN without value pre-height | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-08 | RETURN with value pre-height | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-09 | THROW owner kinds | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-10 | THROW pre-terminal height | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-11 | HALT pre-terminal height | `UNRESOLVED` | `BLOCKS_STATIC_VALIDATION` |
| V-13 | Unreachable instruction rejection | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_STATIC_VALIDATION` |
| V-14 | Complete Unit branch-target boundary policy | `RECOMMENDED_FOR_APPROVAL` | `BLOCKS_STATIC_VALIDATION` for Unit-stream branch validation only |
| R-01 | Entry Selection boundary | `UNRESOLVED` | `CAN_BE_DEFERRED_TO_RUNTIME` |
| R-02 | Function Registration scope | `UNRESOLVED` | `CAN_BE_DEFERRED_TO_RUNTIME` |

The register contains 44 unique IDs, each appearing once as a card and once
in this index, with one primary classification and one priority category.
Accepted sub-rules are listed separately in cards such as K-01 and F-06; they
are not a second primary classification for the candidate decision.

## 13. Decision dependency matrix

| Decisions | Primary domain | Independently answerable? | Implementation dependency / relationship | Runtime-only effect |
|---|---|---|---|---|
| C-01, C-02, C-04, C-09, S-01, F-01, F-02, F-04, K-01, K-04, X-01 | Wire-format framing/canonicalization and Section structure | Yes, each schema/presence rule is a separate decision | Section inventory (X-01) and FUNC/stream presence mapping (F-02) must agree; selected layouts constrain parsing but do not approve one another | None by themselves |
| C-03, C-05–C-07 | CONS type inventory and conditional Float64 value conformance | Yes; type existence, basic finite/signed-zero support, and exceptional-value policy are separate decisions with conditional applicability | Decide C-03 first. If it excludes Float64, C-05–C-07 have no active Profile 1.0 encoding. If C-03 includes it, C-05 determines finite/signed-zero support. C-06 and C-07 govern Infinity and NaN only if C-05 selects finite-value support (Option A or B); if C-05 rejects all Float64 values (Option C), they are inactive for Profile 1.0 and may be retained only as future-profile policy. No dependency implies approval | Runtime arithmetic semantics remain separate |
| S-02, S-05 | Cross-Section identity and static name resolution | Yes, each identity/name-resolution rule can be approved separately | Both are needed before final static Function identity resolution | Runtime registration timing remains separate |
| S-04 | Cross-Section identity / deterministic IDs | Yes | Must precede deterministic Unit ID assignment in K-02 | Filesystem path resolution is not implied |
| F-03, F-07, X-02 | Cross-Section structure and static Function linking | Yes, but linked validation depends on each result | Static Function linking needs descriptor symbol/owner validity (F-03), unique descriptor identity (F-07), and resolved target/arity rules (X-02); S-02/S-05 define name mapping | Runtime activation and registration timing remain R-02 |
| X-03 | Serialized METHOD_CALL profile boundary and conditional method-call resolution | Yes for the profile boundary; Option B implementation dependencies are conditional | X-01 governs Section support, including current CLAS exclusion. S-01 is relevant if a method reference uses SYMB. S-02/F-03/F-07/X-02 apply only if a later approved model maps method identities to Function identities/descriptors and their call rules; S-05 applies only if that model reuses its namespace/import rules. S-03 has no established method-identity dependency. Option B requires an explicit method-symbol representation and descriptor/member mapping, plus a CLAS decision if needed; no such future decisions or IDs are created here. ADR-013 remains the accepted opcode constraint | Option A adds no dispatch; Option B requires a separate executable Runtime contract |
| C-08, F-05 | Static constant-use validation | C-08 relationship and F-05 exact type set are separate votes | F-05 applies the exact default-eligible type set consistently with C-08; CONS framing/record parsing does not depend on either vote | Runtime default evaluation is not specified |
| K-02, K-03, K-05, V-01, V-05, V-06 | Cross-Section structure and static Unit verification | Yes, each acceptance/semantic rule is separately answerable | Complete Unit verification needs Unit identity/source rules (K-02), minimum inventory (K-03), empty-stream policy (K-05), initial height (V-01), end behavior (V-05), and normal-end height (V-06) | Entry selection remains R-01 |
| V-02, V-07–V-11 | Static terminal stack verification | Yes; owner kind and each terminal's pre-height/residual policy are separate votes | Complete terminal verification requires RETURN owner/height decisions (V-02, V-07, V-08), THROW owner/height decisions (V-09, V-10), and HALT pre-height (V-11). Residual-value policy is part of each height decision, not a separate vote | Throwable type checking remains separately deferred by V-04 |
| V-13 | Static reachability policy | Yes, independently answerable | Applying the policy requires the selected stream inventory/root and decoding rules (K-03, K-05, V-01); it does not depend on terminal pre-height decisions | None |
| V-14 | Complete Unit-stream branch-target boundary policy | Yes, independently answerable for the Unit extension; Function target boundaries are derived from ADR-013 | Applying the policy requires selected CODE layout and Unit inventory/stream ranges (K-01, K-02, K-03, K-05) and decoding. The Unit decision covers opcode-start versus operand-byte targets, same-Unit confinement, and exclusive-end handling. If the exclusive end is permitted, Unit completion rules (V-05/V-06) are dependencies. This does not reopen Function-stream rules | None |
| R-01 | Runtime-only selection boundary | Yes | Does not block static validation of all serialized Units | Selection authority and which eligible Unit runs are Runtime concerns |
| R-02 | Runtime-only registration behavior | Yes | Does not replace X-02's static target resolution or descriptor uniqueness | Registration timing, activation, collisions, and conditional declarations are Runtime concerns |

Dependencies constrain implementation sequencing only. They neither merge
the decisions nor grant approval to a dependent rule.

## 14. Recommended decision order

This is a proposal, not an authorized implementation plan:

1. Confirm baseline classifications and preserve D-01–D-06.
2. Decide CONS/SYMB/FUNC/CODE frame layouts, exact lengths, empty forms, and
   section presence. Decide the C-03 Float64 type inventory before C-05 basic
   float behavior; C-06/C-07 apply to Profile 1.0 only if C-03 includes
   Float64 and C-05 selects finite-value support (Option A or B).
3. Decide names, source identity, defaults, duplicate descriptor behavior,
   and static cross-Unit link rules.
4. Decide minimum/empty Unit policy, Unit root/fallthrough/final height, and
   each terminal owner/pre-stack/residual rule; preserve ADR-013 Function
   behavior without extending it to Units.
5. Record an explicit static-versus-Runtime boundary for Entry Selection and
   Function Registration.
6. Keep proposed numeric limits unapproved pending the separate R-08
   benchmark and maintainer-approval process.
7. Only after a separate explicit authorization may implementation begin.

## 15. Authorization boundary

This is a decision-preparation document only. It approves no proposal,
modifies no accepted ADR/specification, and grants no Phase 3 or Phase 4
authorization. D-01 through D-06 remain unchanged. No proposed numeric limit
other than the already accepted 16 MiB complete CODE Section maximum is
promoted. No implementation, benchmark, fixture, test, or runtime work was
performed.
