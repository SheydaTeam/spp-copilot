# Phase 3 Final Acceptance Audit

**Audit date:** 2026-12-05

**Exact current HEAD:** `f66e4c0cc346965c2e26498ce690862ab90d61db`

**Worktree state:** Dirty; implementation and audit review artifacts are
uncommitted. Current test results therefore test the current dirty worktree,
not a commit hash.

**Recorded earlier Actions source revision:** `66bf7e710bde4b38343425170e6c4425cd767e73`

## 1. Executive Summary

The implemented package-format code exists and the focused local suites pass,
but Phase 3 acceptance is not established. The implementation has not been
validated by a PHP 8.0-8.5 64-bit matrix on the current revision, package
signature tampering is not covered end to end, Native-Sodium absence is
skipped locally, and META/CBM validation is incomplete against ADR-014.

The bytecode verifier is only a compiler-facing static verifier for the
implemented instruction subset. It does not establish that every implemented
opcode has an independent invalid-form test or that all future VM resource
and cross-reference requirements are complete.

**Final decision:** `BLOCKED_BY_PHASE_3_ISSUES`

## 2. Verified Implementation Inventory

| Area | Source | Audit result |
|---|---|---|
| SPB container parser/serializer | `packages/compiler/src/Spp/Package/SpbContainer.php` | Implemented fixed 64-byte header, 32-byte directory entries, 5-32 section count, 64-bit guard, bounds, canonical placement, unknown optional ordering, and final SIGN checks. It does not implement signing or trust. |
| Four-byte constant identifier | `SpbContainer.php:82`, builder and tests | Uses canonical wire type `CONS`. This resolves the 5-byte prose conflict; accepted header/directory widths remain unchanged. |
| META parser | `packages/compiler/src/Spp/Package/SpbMeta.php` | Parses the 20-byte header, TLV ordering, required field lengths, UUIDv4 bits, three-component formats/ranges, and feature encoding. It does not implement every inventory/detail rule in ADR-014. |
| CBM validation and build ID | `packages/compiler/src/Spp/Package/CompilerBuildManifest.php` | Validates CBM header, five fields, ascending record fields, and trailing bytes. It calculates the accepted domain-separated digest and build ID. It does not validate compiler source revisions or the complete dependency-lock, build-config, and toolchain inventory encodings. |
| ADR-002 transcript | `packages/compiler/src/Spp/Package/CanonicalSigning.php` | Constructs the domain-separated header, entry count, exact 32-byte entries, non-SIGN SHA-256 digests, and 18-byte SIGN prefix. |
| SIGN envelope | `packages/compiler/src/Spp/Package/SignEnvelope.php` | Enforces algorithm 1, 16-byte key ID, and 64-byte signature, for exactly 82 bytes. |
| Builder | `packages/compiler/src/Spp/Package/SpbBuilder.php` | Canonical section ordering/padding, explicit signer interface, 82-byte SIGN generation. No private key storage or signing implementation. |
| Reader | `packages/compiler/src/Spp/Package/PackageReader.php` | Returns `SpbContainer` structural data only. |
| Inspector/CLI | `packages/compiler/src/Spp/Package/PackageInspector.php`, `packages/compiler/bin/spp-package.php` | CLI and API expose `verified=false` and `trusted=false`. |
| Native-Sodium preflight | `packages/compiler/src/Spp/Package/NativeSodiumPreflight.php` | Checks architecture, native extension, detached function origin, and Ed25519 constants. It does not perform the RFC 8032 preflight self-test required by ADR-003. |
| Detached verification | `packages/compiler/src/Spp/Package/DetachedSignatureVerifier.php` | Checks lengths and calls `sodium_crypto_sign_verify_detached()`. It returns boolean only and has no trust state. |

### Trust-boundary finding

The structural Reader, Inspector, and detached verifier remain separate:

- `SpbContainer` and `PackageInspector` do not claim verification or trust.
- `DetachedSignatureVerifier::verify()` returns signature validity only.
- It does not integrate the custom Ed25519 public-key validator or Trust Ring.
- It does not establish package publisher authenticity.

This boundary is consistent with the approved scope.

## 3. Test Evidence

### 3.1 Commands and current local results

| Command | Result |
|---|---|
| `composer test -- --do-not-cache-result` | PASS: 67 tests, 145 assertions |
| `vendor/bin/phpunit --configuration tests/phase3/phpunit.xml --do-not-cache-result` | PASS: 3 tests, 18 assertions |
| `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml --do-not-cache-result` | PASS with one skip: 13 tests, 282 assertions, 1 skipped |
| `git diff --check` | PASS |

PHP used locally: `8.5.13`, Linux x86_64, CLI, `PHP_INT_SIZE=8`, Native Sodium
loaded.

The local suite is not a six-version compatibility matrix. PHP 8.0, 8.1, 8.2,
8.3, and 8.4 were not executed for this current dirty revision.

### 3.2 PHP compatibility matrix

| PHP version | Current revision tested | 64-bit/PHP_INT_SIZE evidence | Result |
|---|---:|---|---|
| 8.0 | No | Not run | Not established |
| 8.1 | No | Not run | Not established |
| 8.2 | No | Not run | Not established |
| 8.3 | No | Not run | Not established |
| 8.4 | No | Not run | Not established |
| 8.5 | Yes | x86_64 CLI, `PHP_INT_SIZE=8` | Passed local package/compiler suites |

Historical GitHub Actions evidence exists for commit
`66bf7e710bde4b38343425170e6c4425cd767e73`, but it is not evidence for current
dirty HEAD `f66e4c0cc346965c2e26498ce690862ab90d61db`. It may not be inferred
to validate the new package implementation.

The Native-Sodium workflow has a six-version matrix and architecture assertion,
but no remote run of the current revision is reported here.

### 3.3 Package test evidence

References:

- Container tests: `packages/compiler/tests/SpbContainerTest.php`
- META tests: `packages/compiler/tests/SpbMetaTest.php`
- Signing tests: `packages/compiler/tests/CanonicalSigningTest.php`
- Package API tests: `packages/compiler/tests/SpbPackageApiTest.php`
- Native-Sodium tests: `tests/native-sodium/NativeSodiumEvidenceTest.php`

Present evidence includes:

- Minimal canonical container.
- 5-entry and 32-entry boundaries.
- Unsorted unknown optional sections.
- Unsupported SIGN algorithm.
- Trailing bytes after SIGN.
- Excess-zero-padding tampering.
- 148-byte META fixture.
- 206-byte CBM and build-ID digests.
- Canonical transcript with an unknown optional section.
- 82-byte SIGN envelope.
- Builder/Reader/Inspector separation.
- Valid and tampered detached-signature API vectors.

Missing or incomplete evidence:

1. No actual end-to-end package transcript tampering test verifies that a
   signature becomes invalid after every signed header/directory/section field
   is changed.
2. No actual package-signature test uses the `SpbBuilder` package bytes,
   reconstructs the canonical transcript, signs it with an ephemeral key, and
   verifies that package through `DetachedSignatureVerifier`.
3. The excess-padding test in `SpbContainerTest.php:72-92` does not revise
   directory offsets and section lengths after inserting a byte. It is not
   strong proof of canonical minimal-padding rejection.
4. No package fixture proves exact 32-entry, unknown optional sorting, and
   minimal padding simultaneously with independent expected bytes.
5. No malformed u64 high-byte, directory truncation, overlap, or fuzz corpus
   test exists in the package suite.
6. No test covers duplicated, unsorted, or unknown non-critical duplicate META
   TLV fields.
7. No test covers the complete CBM inventory encodings and rejection rules.

### 3.4 Native-Sodium absence

`tests/native-sodium/NativeSodiumEvidenceTest.php:377-382` skips the no-Sodium
subprocess test if this PHP build loads Sodium even under `php -n`.

On this local PHP 8.5.13 build, the skip occurred. Native-Sodium absence was
not actually observed and failed closed. The package
`NativeSodiumPreflight::assertSupported()` has no direct package-suite test
for missing Sodium, missing constants, non-native function origin, or
`PHP_INT_SIZE !== 8`.

## 4. Bytecode Verifier Readiness

Implemented opcodes: 21 IDs, `0x00-0x14`:

`NOP, CONST, LOCAL_GET, LOCAL_SET, DUP, POP, ADD, SUB, MUL, DIV, CONCAT, EQ,
IDENTICAL, LT, JUMP, JUMP_IF_FALSE, FUNCTION_CALL, METHOD_CALL, RETURN, THROW,
HALT`.

Sources:

- Registry: `packages/compiler/src/Spp/Compiler/Bytecode/OpcodeRegistry.php`
- Stack effects: `OpcodeDefinition.php`
- Instruction decoding: `InstructionDecoder.php`
- Operand ULEB/u8 decoding: `OperandCodec.php`
- Static verifier: `BytecodeVerifier.php`

Readiness findings:

- Every opcode is present in one registry definition and each has a stack-effect
  method value. This is necessary but not sufficient as independent opcode
  semantics evidence.
- ULEB128 decoding is canonical, bounded to 32 bits, and rejects truncation,
  overflow, and noncanonical encodings.
- Constant, parameter-default, local index, call symbol, function/method
  reference, EQ mode, typing mode, RETURN flag, and HALT-in-function checks
  exist.
- JUMP/JUMP_IF_FALSE targets must match decoded instruction boundaries.
- Stack underflow, join-height inconsistency, fallthrough, unreachable code,
  and basic function/class/symbol references are checked.
- Malformed instruction bytes and unknown opcodes are rejected before package
  execution (there is no Runtime execution yet).

Missing verifier functionality or evidence:

1. `FUNCTION_CALL` argc is not checked against the target function descriptor's
   parameter count.
2. `METHOD_CALL` argc and receiver requirements are not checked against a
   complete method signature.
3. There is no explicit malformed-operand test for every opcode or every
   invalid operand class.
4. No instruction-count, code-byte, operand-stack-depth, function count,
  local-count, symbol-count, or constant-count bound is enforced.
5. No VM-managed resource-limit model exists.
6. No code is present that serializes Phase 2 bytecode into SPB sections.
7. No package end-to-end test exists for Compiler -> IR -> bytecode -> SPB ->
   signature -> reader.
8. No runtime-side decoder/verifier exists. The existing verifier operates on
   in-memory `BytecodeProgram` objects.
9. The tests do not demonstrate invalid forms for all 21 opcodes.

## 5. Security and Trust-Boundary Review

Positive findings:

- Structural parser fails before payload copying for proven ranges.
- 64-bit guard exists in container, META, and Builder.
- Unsupported/unknown flags, reserved bytes, truncation, overlap, and final
  SIGN size are rejected.
- The package API has no `VerifiedPackage` or trusted-package result.
- Private signing material is not present in source or tests.
- Package signing is isolated behind `PackageSignerInterface`.
- Encryption and custom cryptography are absent.

Issues:

1. The native preflight omits the ADR-003 RFC 8032 known-answer self-test.
2. Native-Sodium absence is not executable in the available PHP 8.5.13 build.
3. Detached verification returns false for an invalid signature and catches
   exceptions, but no package-level trust decision or Trust Ring is present.
   Signature validity alone is not authentication.
4. `CompilerBuildManifest::validate()` is structural but incomplete against
   ADR-014's inventory/source/toolchain rules.
5. The package implementation does not reconstruct or verify a complete package
   signature. The Builder/Reader are structurally separable but not
   cryptographically integrated in an accepted end-to-end package path.
6. META unknown-noncritical TLV duplicate handling may permit duplicate field
   IDs in some cases because `previousTag` is not updated when an unknown
   noncritical tag is skipped.
7. The current dirty worktree is not immutable or CI-tested at its exact
   current hash.

## 6. Unresolved Issues

1. Final package signature verification against a real package is missing.
2. Package tampering coverage is not complete across all signed fields.
3. Native-Sodium absence and preflight self-test are missing executable
   evidence.
4. PHP 8.0-8.5 matrix evidence is missing for the current implementation.
5. CBM inventory validation is incomplete.
6. META duplicate unknown TLV handling needs correction or a test before
   acceptance.
7. The package suite lacks a complete 64-bit/SAPI architecture matrix.
8. Bytecode verifier coverage and resource-bounds coverage are insufficient
   for Phase 4 readiness.

## 7. Phase 4 Prerequisite Checklist

| Prerequisite | Status | Evidence |
|---|---|---|
| Accepted container format | Partially implemented | ADR-001 accepted; implementation present but acceptance tests incomplete |
| Accepted META/CBM format | Partially implemented | ADR-014 accepted; parser incomplete against full inventory rules |
| Accepted canonical signing transcript | Implemented/tested locally | ADR-002 unit construction test exists |
| Package Builder/Reader/CLI | Implemented/tested locally | Unit and inspector evidence exist |
| Package signature verification end to end | Missing | No complete signed-package verify/reject flow |
| Native-Sodium preflight | Partially implemented | Origin/constants checks exist; no RFC self-test |
| Native-Sodium absence fail-closed evidence | Missing locally | Existing suite skips because this PHP build loads Sodium |
| Trust Ring/public-key validation | Missing | ADR-004 integration remains out of scope/not implemented |
| 64-bit architecture preflight | Partially implemented | PHP package classes guard `PHP_INT_SIZE`; actual Runtime SAPI preflight absent |
| 64-bit PHP 8.0-8.5 matrix | Missing for current revision | Only PHP 8.5.13 local evidence |
| Bytecode verifier completeness | Missing evidence | Basic static verifier exists; incomplete instruction and resource coverage |
| Runtime architecture/resources | Unspecified | Phase 4 proposal identifies components but resource limits and diagnostics remain incomplete |
| No VM/eval/license/encryption work | Confirmed | No VM or prohibited integration is present |

## 8. Runtime Architecture Readiness

Already specified:

- Pure-PHP Runtime and VM.
- Native-Sodium-only detached signature verification.
- 64-bit-only platform policy.
- Package before bytecode execution.
- Fixed package and bytecode verifier concepts.
- Ed25519 trust-ring key constraints under ADR-004.
- Encryption disabled.

Still unspecified or unimplemented:

- Actual Runtime bootstrap and SAPI preflight implementation.
- Trust Ring binary/parser and runtime storage.
- Custom public-key validator integration.
- Runtime diagnostics registry implementation.
- Resource limits and exact runtime deterministic error mapping.
- End-to-end Runtime package verification pipeline.
- VM execution semantics for each implemented opcode.
- Differential native-PHP semantics for all supported constructs.
- Object/class/exception/native-import runtime behavior where approved.

The Phase 4 proposal conflicts with no accepted ADR in requiring Native Sodium,
64-bit PHP, package verification before execution, and no VM/license/encryption.
It cannot proceed until the accepted package and verifier prerequisites above
are actually completed and tested.

## 9. Final Decision

`BLOCKED_BY_PHASE_3_ISSUES`

The project is not ready to begin Phase 4. Phase 3 still needs complete
end-to-end signed-package verification, package tampering evidence, complete
META/CBM validation, executable Native-Sodium absence/preflight evidence, and
current-revision PHP 8.0-8.5 64-bit compatibility evidence. The bytecode
verifier also needs stronger argument, resource, cross-section, and
instruction-invalid-form coverage before it is a reliable Phase 4 prerequisite.
