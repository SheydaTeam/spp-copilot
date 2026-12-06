# Phase 3 Remediation Plan

**Plan status:** `REMEDIATION_PLAN_READY`

**Primary input:** `docs/reports/PHASE-3-FINAL-ACCEPTANCE-AUDIT.md`

**Primary audit SHA-256:** `a2e5391f8f364c59f07283b4b81cae87094e037bd7a7df6f9a66a0aa9b69af00`

**Repository HEAD at planning:** `f66e4c0cc346965c2e26498ce690862ab90d61db`

**Scope:** Planning only. No implementation, specification, ADR, cryptographic
provider, Runtime, Trust Ring, VM, or encryption changes are authorized by this
plan.

## Revision History

| Revision | Date | Change |
|---|---|---|
| 1.0 | 2026-12-05 | Initial remediation plan. |
| 1.1 | 2026-12-05 | Corrected execution order, canonical bytecode decoder/verifier ownership, Phase 3 versus customer-Runtime preflight scope, wrong-Key-ID semantics, baseline preservation, and affected dependencies/checklists. |
| 1.2 | 2026-12-05 | Corrected parallel and joined task dependencies, separated structural from signature tampering, clarified canonical unknown-section ordering and validation stages, and confirmed shared verifier deployment compatibility. |
| 1.3 | 2026-12-05 | Corrected exact task dependencies, HALT semantics, fixed-arity call validation, and canonical unknown-section specification references. |

## 1. Executive Summary

The final Phase 3 audit reports `BLOCKED_BY_PHASE_3_ISSUES`. The work is not
complete enough for Phase 4 authorization.

Remediation must proceed in this order:

1. Freeze and make the tested revision reproducible.
2. Fix and harden META, CBM, container parsing, and canonical placement.
3. Complete Native-Sodium availability preflight and detached-signature verification.
4. Add end-to-end signed-package verification and tampering tests.
5. Complete the canonical shared bytecode decoder/verifier before serialized
   bytecode consumption.
6. Establish trust-boundary guarantees.
7. Run a real PHP 8.0-8.5, 64-bit matrix on the exact remediation revision.
8. Request a new final acceptance audit.

No task may weaken ADR-001, ADR-002, ADR-003, ADR-004, or ADR-014.

## 2. Complete Blocker Inventory

| ID | Finding | Classification | Responsible module/files | Acceptance result required |
|---|---|---|---|---|
| B-01 | No complete package signature verify/reject flow | Missing implementation | `SpbBuilder`, `CanonicalSigning`, `SignEnvelope`, `PackageReader`, `DetachedSignatureVerifier` | Build an ephemeral-key signed package, reconstruct ADR-002 transcript, verify valid package, reject every signed-field tampering |
| B-02 | End-to-end tampering coverage missing | Missing test/evidence | `packages/compiler/tests/SpbContainerTest.php`, package integration tests | One test for header, every directory entry, META/sections, unknown optional entries, SIGN prefix, and signature |
| B-03 | Excess-padding test is weak | Incorrect test | `packages/compiler/tests/SpbContainerTest.php` | Tamper with offsets/lengths and add independent canonical/excess-padding bytes fixtures |
| B-04 | Malformed u64, directory truncation, overlap, fuzz evidence missing | Missing tests; parser should be re-audited | `SpbContainer.php`, `packages/compiler/tests/SpbPackage*Test.php` | High-u64 values, boundaries, overlap, truncation, trailing bytes, and fuzz no-crash/no-allocation findings |
| B-05 | META unknown-noncritical duplicate handling is incomplete | Potential implementation defect | `SpbMeta.php` | Every TLV tag, unknown or known, must be observed in strict sorted order and duplicates rejected; test duplicate tags |
| B-06 | CBM validation does not validate complete inventory semantics | Implementation incomplete | `CompilerBuildManifest.php` | Validate every field type, count, sorting, bounds, source revision, paths, lock/config digest, tool names/versions |
| B-07 | META parser lacks complete acceptance/negative coverage | Untested and partly incomplete | `SpbMeta.php`, `SpbMetaTest.php` | All required fields, ranges, unknown fields, duplicate fields, lengths, UUID, features, and golden fixture |
| B-08 | Native-Sodium preflight lacks RFC 8032 self-test | Implementation missing | `NativeSodiumPreflight.php` | Valid native known-answer succeeds; modified message/signature fails before package/bytecode processing |
| B-09 | Native-Sodium absence and origin fail-closed behavior is unexecuted | Missing evidence; implementation partly present | `NativeSodiumPreflight.php`, `NativeSodiumEvidenceTest.php` | Absence, partial userland shim, full shim, missing constants, and wrong function origin are tested and rejected |
| B-10 | PHP 8.0-8.5 current-revision evidence missing | Missing evidence | `.github/workflows/*compatibility.yml`, package test configuration | Exact revision 64-bit matrix, PHP_INT_SIZE, OS, architecture, SAPI, and results for all six versions |
| B-11 | Verifier lacks complete opcode/operand/argc/resource coverage | Implementation and test incomplete | `OpcodeRegistry.php`, `OpcodeDefinition.php`, `InstructionDecoder.php`, `BytecodeVerifier.php`, `BytecodeTest.php` | Complete opcode matrix, argument bounds, cross-reference checks, resources, and invalid-form tests |
| B-12 | Runtime-side bytecode decoder/verifier absent | Missing implementation for Phase 4 prerequisite | Bytecode package/Runtime surfaces | The same canonical bytecode verification must operate on serialized package data, not only in-memory objects |
| B-13 | Package trust guarantees are incomplete | Architecture evidence missing | `PackageInspector.php`, `DetachedSignatureVerifier.php`, package verification module | Structural parsing must never become trusted; signature result must remain signature validity, not publisher trust |
| B-14 | Worktree is dirty and no exact-current-HEAD evidence exists | Missing immutable evidence | Repository/CI | Remediation implementation committed or immutable snapshot; exact HEAD run all required suites |

### Finding Classification Summary

- Missing implementation: B-01, B-08, B-11, B-12.
- Incorrect or incomplete implementation: B-05, B-06.
- Test/evidence missing: B-02, B-03, B-04, B-07, B-09, B-10, B-14.
- Boundary/evidence gap: B-13.

## 3. Dependency Graph

```text
R-01
  |-- R-02 -> R-03
  |       \-> R-04
  |       |
  |       +-> R-06 <- R-05
  |                 |-> R-07
  |                 \-> R-10
  |
  |-- R-05 -> R-06
  |
  |-- R-08 --\
  |           \-> R-09 <- R-02, R-06
  |
  +-- R-11 <- R-01 through R-10
                |
                v
              R-12
```

R-08 is an independent branch and may proceed while R-02 through R-10 are
underway. R-09 depends exactly on R-02, R-06, and R-08: R-02 exposes bounded
CODE bytes through structural parsing, R-06 establishes successful package
signature verification, and R-08 supplies the canonical decoder/verifier.

R-03 and R-04 are independent branches after R-02. R-05 is independent of
R-02 and joins R-06. R-07 and R-10 are independent branches after R-06;
R-10 is not dependent on R-07. R-11 depends on R-01 through R-10; R-12
depends only on R-11.

### Canonical Bytecode Decoder/Verifier Architecture

The implementation must use one canonical shared bytecode module owned by the
compiler/bytecode package:

- `InstructionDecoder` owns opcode lookup and canonical operand decoding.
- `OpcodeRegistry` and `OpcodeDefinition` own the approved opcode IDs, operand
  types, control-flow kind, and stack inputs/outputs.
- `BytecodeVerifier` owns instruction-boundary, operand, index, reference,
  control-flow, static stack, and resource-bound validation.
- Compiler code generation consumes these same definitions for assembly and
  emitted bytecode.
- Serialized package CODE data is decoded and verified only after successful
  structural and signature verification.
- The future Runtime dispatcher may consume only a verified bytecode artifact
  and must not duplicate or reinterpret opcode formats or stack effects.

The decoder and verifier have separate responsibilities:

1. Decoder: identify opcode/operand boundaries and canonical ULEB/u8 values.
2. Verifier: reject invalid indexes/references/control-flow/stack/resource
   constraints and return a verified immutable artifact or controlled error.
3. Runtime: execute only the verified artifact and implement the approved VM
   semantics; it does not perform format redefinition.

This architecture prevents independent compiler and Runtime interpretations
of opcode IDs and operand widths.

### Required Validation and Execution Pipeline

The remediation acceptance evidence must demonstrate this exact stage order:

1. Resolve and read bounded SPB input.
2. Perform bounded structural package parsing.
3. Complete Native PHP Sodium preflight.
4. Verify the detached package signature.
5. Validate serialized CODE data with the canonical shared decoder/verifier.
6. Initialize execution context and execute instructions only after stages
   1-5 succeed.

Structural parsing may expose bounded CODE bytes before signature verification,
but it must not semantically validate or consume them. No detached signature
verification occurs before successful Native-Sodium preflight. No bytecode
semantic validation or instruction execution occurs before successful package
signature verification.

## 4. Ordered Remediation Tasks

### R-01: Freeze a Remediation Baseline

- **Priority:** P0
- **Dependencies:** None
- **Files expected:** Git/CI metadata, implementation-status docs, tests
- **Implementation requirements:** Before any remediation source changes,
  record the initial Git HEAD, initial worktree status, complete tracked-file
  diff, complete untracked-file inventory, and a source manifest or equivalent
  immutable baseline evidence. Preserve and do not discard, overwrite, or
  silently include unrelated existing changes. After remediation, record a
  separate final immutable revision and its test evidence.
- **Required baseline evidence:** Initial HEAD
  `f66e4c0cc346965c2e26498ce690862ab90d61db`; initial status had no tracked
  modifications and untracked `docs/reports/` only. The baseline snapshot must
  list all tracked diffs and untracked paths so later remediation cannot blur
  them together. Preserve the source manifest or SHA-256 inventory under
  access-controlled or repository-visible evidence.
- **Required tests:** Repository cleanliness check, exact HEAD/source manifest
  verification, full suite.
- **Acceptance criteria:** Every test result identifies the exact source
  revision and no private key or customer data is present.
- **Evidence:** Git commit/SHA or immutable manifest plus run URLs/artifacts.

### R-02: Harden Container Parsing and Canonical Serialization

- **Priority:** P0
- **Dependencies:** R-01
- **Files expected:** `SpbContainer.php`, `SpbBuilder.php`,
  `SpbContainerTest.php`
- **Implementation requirements:** Re-examine every u64 offset/length before
  PHP integer arithmetic or allocation; prove section count, directory,
  offset, length, alignment, overlap, padding, `SIGN`, and package-size bounds
  in a deterministic order. Preserve `CONS`, 64-byte header, 32-byte entry,
  5-32 count, and 82-byte SIGN. Preserve canonical minimal padding and unknown
  optional sorting:
  recognized non-`SIGN` sections retain their accepted canonical relative
  order; unknown optional sections follow all recognized non-`SIGN` sections
  and precede `SIGN`; unknown optional section types are sorted by exact
  four-byte ASCII/byte value in ascending lexicographical order; `SIGN`
  remains final.
- **Specification reference:** Unknown optional placement and sorting are
  specified by the approved revision 1.1 container specification in
  `docs/specs/SPEC-SPB-CONTAINER.md`, section 7.3. The recognized non-`SIGN`
  sequence is defined in the same section and in
  `docs/architecture/ADR/ADR-001-SPB-HEADER.md`, "Section directory"; the
  accepted ADR-001 sequence is:
  `META, CONST, SYMB, CLAS, FUNC, CODE, EXCP, IMPT, SMAP, SIGN`.
  ADR-001 is prose and names `CONST`, while its four-byte directory field
  has no accepted five-byte value. The current Phase 3 container resolution
  is explicitly canonical `CONS`; do not replace `CONS` or alter the accepted
  32-byte directory entry.
  The 4-byte wire spelling for the constant pool is the approved canonical
  `CONS` resolution, not a change to the 32-byte directory entry.
- **Required tests:** High-u64 values, 4/5/32/33 counts, directory truncation,
  overlap, misalignment, excess padding, zero-length/consecutive zero-length,
  final-SIGN end boundary, trailing bytes, unknown critical/optional sections,
  placement, sorting, duplicate identifiers, invalid ordering, and a bounded
  fuzz corpus.
- **Acceptance criteria:** No warning, type error, wraparound, floating-point
  conversion, or allocation occurs before range proof. Independent fixtures
  produce byte-identical containers.
- **Evidence:** Focused test logs, fuzz seed corpus, golden SHA-256 values.

### R-03: Complete META TLV and Unknown-Field Handling

- **Priority:** P0
- **Dependencies:** R-02
- **Files expected:** `SpbMeta.php`, `SpbMetaTest.php`
- **Implementation requirements:** Update `previousTag` for every TLV, including
  unknown noncritical tags. Reject duplicate tags and out-of-order tags before
  any field lookup. Preserve all accepted ADR-014 lengths and required values.
- **Required tests:** Duplicate known/unknown tags, sorted/unsorted known fields,
  unknown critical/noncritical fields, wrong lengths, reserved bytes,
  trailing bytes, UUIDv4, versions/ranges, feature IDs, and golden 148-byte
  META fixture.
- **Acceptance criteria:** Every TLV record is exactly once and sorted; no
  duplicate can bypass the parser; golden META bytes and computed
  `compiler_build_id` remain unchanged.
- **Evidence:** PHPUnit output and independent fixture reproduction.

### R-04: Complete CBM and Compiler Build-ID Validation

- **Priority:** P0
- **Dependencies:** R-02
- **Files expected:** `CompilerBuildManifest.php`, `SpbMetaTest.php`,
  CBM fixture assets
- **Implementation requirements:** Validate field 1 three-component compiler
  version, field 2 source revision algorithm and 20/32 raw bytes, field 3
  dependency-lock inventory and sorted paths/SHA-256 values, field 4
  build-config inventory, field 5 sorted tool names and printable versions,
  all inventory bounds, no symlinks or invalid paths, and clean deterministic
  CBM inputs. Domain-separated build ID remains first 16 bytes of the accepted
  digest.
- **Required tests:** 206-byte golden CBM, all declared hashes, wrong field
  count/order/trailing data, invalid source hash, invalid path, duplicate path,
  unsorted inventory, count bounds, invalid tool name/version, and
  reproducibility/tampering changes.
- **Acceptance criteria:** Every ADR-014 CBM rule is enforced; accepted fixture
  returns the declared digest and build ID; no time, host, absolute path, or
  undeclared input affects output.
- **Evidence:** Independent implementation or Python oracle output plus
  PHPUnit results.

### R-05: Complete Native-Sodium Preflight

- **Priority:** P0
- **Dependencies:** R-01
- **Files expected:** `NativeSodiumPreflight.php`,
  `NativeSodiumPreflightException.php`, Native-Sodium tests/workflows
- **Implementation requirements:** For Phase 3 tooling/tests, enforce
  `PHP_INT_SIZE === 8` on each 64-bit compatibility and package-verification
  job and fail if the assertion differs. This task does not implement or
  authorize the future customer Runtime Platform Preflight.
  Native-Sodium package verification must enforce native
  `extension_loaded('sodium')`, native function internal and extension origin,
  constants 32/64, and ADR-003 RFC 8032 known-answer/modified-message
  self-test. Preserve stable diagnostics.
- **Runtime boundary:** Runtime Platform Preflight in the actual customer
  execution SAPI is deferred to Phase 4, including
  `SPP-RT-PLATFORM-64BIT-REQUIRED` as a proposed/registry-resolved diagnostic.
  This task must not add customer-Runtime preflight integration or Trust Ring
  behavior.
- **Required tests:** Present/absent Sodium, full/partial userland shim,
  missing function/constants, wrong reflection origin, architecture mismatch,
  valid KAT, modified message/signature.
- **Stage order:** Bounded structural package parsing may occur before
  preflight. Native-Sodium preflight must complete before detached signature
  verification. Detached verification must complete before serialized bytecode
  semantic validation. No bytecode semantic validation or execution may occur
  before detached signature success.
- **Acceptance criteria:** Every preflight failure is rejected in the
  preflight stage and never invokes a fallback or shim.
- **Evidence:** PHP 8.0-8.5 subprocess logs, native environment artifacts,
  and no-Sodium process evidence.

### R-06: Implement End-to-End Signed-Package Verification

- **Priority:** P0
- **Dependencies:** R-02, R-03, R-04, R-05
- **Files expected:** `CanonicalSigning.php`, `SignEnvelope.php`,
  `PackageReader.php`, `DetachedSignatureVerifier.php`, integration test files
- **Implementation requirements:** Re-open structural package bytes, validate
  structure first, reconstruct the exact ADR-002 transcript, decode exact
  82-byte SIGN, call native detached verification with the supplied test public
  key, and expose only a signature-validity result. Do not expose verified/trusted
  package state or integrate Trust Ring/custom key validation.
- **Required tests:** Ephemeral keypair valid package, wrong public key, wrong
  signature, modified signed key ID, unsupported algorithm, wrong envelope length,
  modified transcript, modified section, unknown optional section, 32-section
  maximum, and structurally tampered padding.
- **Wrong-Key-ID semantics:** A changed key ID is a change to the 18-byte SIGN
  prefix and thus changes the ADR-002 canonical transcript. The existing
  signature must therefore fail. Phase 3 must not claim that the key ID belongs
  to the supplied public key or that the key is trusted/publisher-authenticated.
  Key ID-to-public-key binding and publisher trust remain deferred to the
  authorized ADR-004 Trust Ring implementation.
- **Acceptance criteria:** Valid package passes only for a valid package
  transcript/signature/key; every malformed/tampered case fails before use.
- **Evidence:** Independent golden transcript bytes, ephemeral key test logs,
  and package tampering vectors.

### R-07: Complete Package Tampering Matrix

- **Priority:** P1
- **Dependencies:** R-06
- **Files expected:** `SpbContainerTest.php`, `CanonicalSigningTest.php`,
  `SpbPackageApiTest.php`, golden fixture assets
- **Implementation requirements:** Add independent structural-tampering and
  signature-transcript-tampering fixtures. The test report must identify the
  rejecting validation layer for every mutation.
- **Structural-tampering classifications:** Excess or non-minimal padding,
  invalid alignment, invalid offsets or lengths, overlap, truncation, trailing
  data, malformed u64 values, and directory/range violations must be rejected
  by the structural container parser before Native-Sodium preflight or
  signature verification. Padding bytes are not signed as padding and must
  not be described as ADR-002 signature-transcript mutations.
- **Signature-transcript-tampering classifications:** Header modifications,
  directory-entry modifications, non-SIGN section-data modifications,
  SIGN algorithm/key-ID prefix modifications, and signature bytes modifications
  must be classified as canonical-transcript or detached-signature tampering.
  A modified key-ID prefix changes the transcript and invalidates the existing
  signature; it does not establish or change Key ID/public-key binding.
- **Required tests:** One independent mutation per structural field and signed
  field, plus excess padding, truncation, trailing bytes, malformed u64,
  overlap, and invalid ranges.
- **Acceptance criteria:** Structural mutations are rejected structurally.
  Structurally valid transcript/signature mutations reach signature verification
  and fail deterministically; valid package signature and tampered package
  tests are distinguishable by exact validation layer.
- **Evidence:** Fixture manifests and test logs.

### R-08: Complete OPCODE and Verifier Coverage

- **Priority:** P1
- **Dependencies:** R-01
- **Files expected:** `OpcodeRegistry.php`, `OpcodeDefinition.php`,
  `InstructionDecoder.php`, `OperandCodec.php`, `BytecodeVerifier.php`,
  `BytecodeTest.php`
- **Implementation requirements:** Implement or complete one canonical shared
  decoder/verifier contract owned by the compiler/bytecode module. Add
  descriptor argument-arity validation, receiver handling, index bounds,
  operand-count/type validation,
  instruction/code-byte bounds, stack-depth bounds, and deterministic resource
  limit checks. The implementation must not invent semantics; approved opcode
  stack effects and operands remain normative.
- **Shared deployment requirement:** The canonical decoder/verifier is one
  source implementation of truth. Phase 3 remediation may reuse it for
  compiler and serialized-CODE verification, and a future Runtime delivery
  must bundle that implementation or an equivalent immutable build of the same
  source rules. It must not create a duplicate Runtime opcode implementation
  and it must not require Composer on the customer host.
- **Required tests:** Every opcode has valid, truncated, overflow,
  noncanonical, out-of-range, wrong-mode, and wrong-reference cases as
  applicable.
- **Acceptance criteria:** Every implemented opcode is represented in an
  independent positive/negative test matrix and malformed instructions cannot
  reach later execution.
- **Evidence:** Opcode coverage report, PHPUnit JUnit or test summary.

### R-09: Introduce Serialized Bytecode Verification Before End-to-End Use

- **Priority:** P1
- **Dependencies:** R-06, R-08, R-02
- **Files expected:** Bytecode serializer/verifier, package section integration,
  end-to-end tests
- **Execution-order requirements:** Resolve/read bounded SPB input; perform
  bounded structural container parsing and META/section locating; complete
  Native-Sodium preflight; verify the detached package signature; only after
  signature success, validate serialized CODE data and references. Bytecode
  must not be semantically consumed or passed to execution before signature
  success.
- **Implementation requirements:** Verify bytecode from serialized SPB data
  using the canonical shared instruction decoder and bounds rules as the
  compiler-facing verifier. No separate Runtime interpretation of opcode IDs
  or stack effects may be introduced. No Runtime execution is authorized in
  this task.
- **Required tests:** Compiler -> bytecode -> serialized CODE section ->
  structural reader -> Native-Sodium preflight -> detached signature success ->
  canonical bytecode verifier; separately, valid signed package with malformed
  bytecode must be rejected, and malformed/unsigned packages must be rejected
  before bytecode validation is attempted.
- **Acceptance criteria:** Structural parsing may expose bounded CODE bytes,
  but they remain unvalidated and unconsumed until signature success. Any
  malformed/unknown/truncated bytecode is rejected after signature success and
  before any execution-context initialization or instruction execution.
- **Evidence:** Golden serialized bytecode and malformed rejection tests.

### R-10: Explicitly Preserve the Package Trust Boundary

- **Priority:** P1
- **Dependencies:** R-05, R-06
- **Files expected:** `PackageInspector.php`, `PackageReader.php`,
  `DetachedSignatureVerifier.php`, package API tests/docs
- **Implementation requirements:** Keep structural package state untrusted.
  Detached verification may return signature-valid/signature-invalid only and
  must not expose a trusted or verified package. Do not integrate Trust Ring
  or custom public-key validation in this module.
- **Required tests:** Inspector state, reader state, verifier result and
  wrong-public-key cases. Assert no API/class exposes `trusted=true` or
  `verified=true`.
- **Acceptance criteria:** A signature-valid result does not imply key trust
  or publisher authentication. A modified signed Key ID changes the transcript
  and invalidates the existing signature, but no package API may claim that
  the key ID was bound to the supplied public key.
- **Evidence:** API tests and source boundary review.

### R-11: Establish the Six-PHP 64-Bit Compatibility Matrix

- **Priority:** P0
- **Dependencies:** R-01 through R-10
- **Files expected:** `.github/workflows/compiler-compatibility.yml`,
  `.github/workflows/native-sodium-evidence.yml`,
  `.github/workflows/custom-ed25519-compatibility.yml`, add Phase 3 package
  workflow/job if needed
- **Implementation requirements:** Run package, verifier, compiler, Phase 3,
  Native-Sodium, and META/CBM suites on PHP 8.0, 8.1, 8.2, 8.3, 8.4, and 8.5
  with architecture assertions. Record PHP version/build, `PHP_INT_SIZE`,
  OS, architecture, SAPI, source SHA, tests, failures/skips, and workflow URL.
  A different integer size must fail. These matrix assertions apply only to
  Phase 3 tooling/test processes. Actual customer Runtime Platform Preflight
  in PHP-FPM/Apache/WordPress remains deferred to Phase 4 and is not claimed
  by Phase 3 workflow evidence.
- **Required tests:** Every matrix row, native absence controlled process,
  package tampering, verifier malformed forms, and full suite.
- **Acceptance criteria:** All six 64-bit rows pass the package suite on the
  exact remediation revision; no row skips cryptographic or package evidence.
- **Evidence:** Workflow run, environment artifacts, JUnit/test summaries,
  and exact revision source manifest.

### R-12: Final Regression and Acceptance Audit Request

- **Priority:** P0
- **Dependencies:** R-11
- **Files expected:** Implementation status/report/docs; no source cryptography
  changes
- **Implementation requirements:** Run full compiler, Phase 3 specification,
  Native-Sodium, and package suites. Request a new final acceptance audit.
- **Execution-order evidence:** The acceptance run must demonstrate bounded
  structural parsing, Native-Sodium preflight, package signature verification,
  and only then serialized bytecode semantic validation; no test may execute
  instructions before these stages succeed.
- **Required tests:** Full suite, `git diff --check`, fixture digests,
  manifest verification, matrix evidence.
- **Acceptance criteria:** No blocker remains in the audit checklist and no
  untested or skipped cryptographic/package requirement remains.
- **Evidence:** New audit report, exact HEAD, workflow artifacts, test logs.

## 5. Opcode Verification Coverage Matrix

Source: `OpcodeRegistry.php:15-35`, `OpcodeDefinition.php`, `BytecodeVerifier.php`,
`InstructionDecoder.php`, and `BytecodeTest.php`.

| ID | Opcode | Operands | Stack in -> out | Existing validation/tests | Missing required coverage/implementation |
|---|---|---|---|---|---|
| 0x00 | NOP | None | 0 -> 0 | Branch join test uses NOP | Standalone positive test, stack/control-flow invalid sequence test |
| 0x01 | CONST | ULEB constant index | 0 -> 1 | Constant index test, golden output | Truncated/noncanonical/overflow index tests |
| 0x02 | LOCAL_GET | ULEB local index | 0 -> 1 | General local assignment/generation | Negative/out-of-range local test and no-operand/truncated operand test |
| 0x03 | LOCAL_SET | ULEB local index | 1 -> 0 | LOCAL_SET generation | Out-of-range, underflow, truncated, noncanonical operand tests |
| 0x04 | DUP | None | 1 -> 2 | Stack join/control-flow test uses DUP | Standalone underflow/overflow and repeated DUP sequence tests |
| 0x05 | POP | None | 1 -> 0 | Stack underflow test and branch test | Standalone underflow and normal generated-POP test |
| 0x06 | ADD | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x07 | SUB | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x08 | MUL | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x09 | DIV | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x0A | CONCAT | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x0B | EQ | U8 comparison mode | 2 -> 1 | EQ generated for `==`; verifier rejects mode != 0 | Valid mode 0 positive; invalid mode, missing/truncated operand tests |
| 0x0C | IDENTICAL | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x0D | LT | None | 2 -> 1 | Binary operator generation test | Operand underflow/overflow and malformed instruction test |
| 0x0E | JUMP | ULEB branch target | 0 -> 0 | Branch boundary tests | Target into operands/middle of instruction and target outside code tests |
| 0x0F | JUMP_IF_FALSE | ULEB branch target | 1 -> 0 | Branch generation, join and underflow tests | Target into operand/outside code, fallthrough and missing operand tests |
| 0x10 | FUNCTION_CALL | Symbol ULEB, argc ULEB, typing U8 | argc -> 1 | Symbol/function reference and typing mode tests | argc vs target parameter count, argc overflow, symbol index, missing operands |
| 0x11 | METHOD_CALL | Symbol ULEB, argc ULEB, typing U8 | argc+1 -> 1 | Method descriptor/reference tests | argc vs method signature, receiver stack, missing descriptor, typing mode |
| 0x12 | RETURN | U8 value flag | flag 0/1 -> terminal | Generator output and verifier flag check | Missing operand, invalid flag 2, stack underflow for flag=1 |
| 0x13 | THROW | None | 1 -> terminal | Generator/disassembler test | Stack underflow, invalid followthrough/reachability tests |
| 0x14 | HALT | None | 0 -> terminal | Existing verifier rejects HALT inside function descriptors | `ADR-013` and `OPCODE-REFERENCE.md` permit HALT only for a top-level unit, not for a function; test top-level-unit HALT positive and function-context HALT negative where top-level-unit serialization is implemented |

Implementation changes required:

- `FUNCTION_CALL`: verify that argc is valid for the target function
  descriptor. The approved profile rejects references and variadics and has
  fixed parameter descriptors; see `IrValidator.php` and ADR-013's function
  descriptor profile. Therefore the verifier must enforce a fixed call arity
  of exactly the descriptor parameter count until an approved optional/variadic
  descriptor contract exists.
- `METHOD_CALL`: apply the same fixed-arity rule to the method descriptor and
  include exactly one receiver on the operand stack. The approved subset does
  not currently support executable METHOD_CALL generation or descriptor
  parameter semantics; no optional or variadic method call semantics may be
  inferred.
- Every ULEB operand must be validated by canonical ULEB decoder and 32-bit
  bounds.
- Every u8 operand must reject missing/truncated bytes and invalid enum values.
- Jump targets must remain on instruction boundaries and inside reachable code.
- Add explicit stack overflow/depth and instruction/code/resource bounds.

## 6. PHP Compatibility Test Matrix

| PHP series | Required package/compiler suite | Architecture assertion | SAPI evidence | Native Sodium evidence | Required result |
|---|---|---|---|---|---|
| 8.0 | Full package suite, compiler, Phase 3, Native-Sodium | `PHP_INT_SIZE === 8` or fail | CLI; web SAPI only if an environment is available | Present and absent process evidence where runnable | No skips for package/signature evidence |
| 8.1 | Same | Same | Same | Same | Same |
| 8.2 | Same | Same | Same | Same | Same |
| 8.3 | Same | Same | Same | Same | Same |
| 8.4 | Same | Same | Same | Same | Same |
| 8.5 | Same | Same | Same | Same | Same |

Matrix evidence must record:

- Exact PHP version/build.
- `PHP_INT_SIZE`.
- OS and architecture.
- SAPI.
- Native-Sodium loaded and reflection origin.
- Source commit/SHA.
- Test command.
- Test/failure/error/skip counts.
- Workflow URL and artifact paths.

CLI success does not prove PHP-FPM or Apache. Web-SAPI and WordPress evidence
remain a separate result and must be `NOT RUN` if unavailable.

## 7. Package Trust-Boundary Guarantees

The final Phase 3 API must preserve these invariants:

1. `SpbContainer`, `PackageReader`, and `PackageInspector` return structure only.
2. No package object contains `trusted=true`, `verified=true`, or an equivalent
   bypass state.
3. Structural parser success does not imply signature validity.
4. Signature validity does not imply public-key trust or publisher identity.
5. Trust Ring/public-key validation remains outside Phase 3 and requires
   ADR-004 implementation authorization.
6. The custom Ed25519 public-key validator is not integrated into these
   classes.
7. No VM or bytecode execution occurs before structural and signature checks.
8. Native-Sodium preflight must precede detached verification and fail closed.

## 8. Final Phase 3 Acceptance Checklist

- [ ] Exact remediation revision is recorded.
- [ ] Container range/overflow/padding/unknown-section tests pass.
- [ ] META 148-byte golden fixture and all negative fields pass.
- [ ] CBM 206-byte fixture and all inventory rules pass.
- [ ] Native-Sodium KAT/preflight and absence/fallback tests pass.
- [ ] Signed package valid/invalid/tampering tests pass.
- [ ] Every signed field mutation rejects a package.
- [ ] Unknown optional section ordering/transcript tests pass.
- [ ] `CONS` remains canonical and ADR-001/ADR-002/ADR-014 byte values are unchanged.
- [ ] Every implemented opcode has positive and invalid-form coverage.
- [ ] HALT is accepted only at the explicitly specified top-level unit boundary
  and rejected in all function code streams.
- [ ] Argc, call signature, jump, index, stack, and resource bounds are validated.
- [ ] Serialized CODE data is validated by the canonical shared bytecode
  decoder/verifier only after successful structural and detached-signature
  verification, and before execution-context initialization or instruction
  execution.
- [ ] Package API never exposes trusted/verified state.
- [ ] Structural and signature verification precede serialized bytecode semantic validation.
- [ ] A modified signed Key ID invalidates the existing signature and does not
  imply Key ID/public-key or publisher trust.
- [ ] Customer Runtime Platform Preflight is explicitly excluded from Phase 3
  acceptance evidence.
- [ ] PHP 8.0-8.5 matrix passes on 64-bit environments.
- [ ] Native-Sodium absence evidence is executable and not skipped.
- [ ] `git diff --check` passes.
- [ ] Full suite, JUnit summaries, workflow artifacts, and exact SHA are available.

## 9. Conditions for a New Final Acceptance Audit

Request a new audit only after:

1. R-01 through R-12 have independent evidence.
2. The exact remediation revision is committed or immutably manifested.
3. The PHP 8.0-8.5 matrix is current and all rows pass.
4. Every skipped cryptographic/package test is resolved or explicitly not
   applicable with evidence.
5. No source/spec conflict remains unresolved.
6. The final audit report is reproducible from artifacts.

## 10. Specification and Security Conflicts

No accepted ADR is changed by this plan.

Known resolution points that require implementation not acceptance:

- The 5-byte prose `CONST` conflict is resolved by the approved canonical
  4-byte `CONS` identifier.
- The implementation must not add a 5-byte `CONST` directory type.
- No custom Ed25519 key-validation gate or Runtime Trust Ring may be added.
- Native-Sodium-only verification and 64-bit-only PHP remain mandatory.

## Final Status

`REMEDIATION_PLAN_READY`
