# Test Strategy

## Test domains

| Domain | Required coverage |
|---|---|
| Parser | PHP 8.0 syntax; supported subset; deterministic diagnostics |
| Analyzer | Feature registry; symbol resolution; type and namespace checks |
| IR | Stable node contract; deterministic serialization; invalid IR rejection |
| Bytecode | Opcode coverage, labels, stack effects, verifier, disassembler |
| Package | Header, directory, bounds, digest, signature, format/Runtime compatibility |
| Signature | Native Sodium tampering, wrong key, malformed signature, canonical signing |
| Native Sodium preflight | Extension identity, SAPI availability, required APIs/constants, minimum libsodium version, fail-closed behavior |
| VM | Dispatch, calls, objects, exceptions, state isolation, resource limits |
| PHP semantics | coercion, precedence, arrays, closures, exceptions, visibility |
| Native bridge | allowlist, descriptor identity, return values, callback lifecycle |
| WordPress | hooks, filters, callback removal, activation, frontend/admin behavior |
| Fuzzing | Parser, IR, bytecode decoder, package reader, native descriptors |
| Benchmarks | compile time, package verification, cold/warm VM, peak memory |

## PHP compatibility matrix

| Version | Compiler host | Target semantics | Runtime parse/execution |
|---|---|---:|---|
| 8.0 | Required | Required | Required |
| 8.1 | Required | Required | Required |
| 8.2 | Required | Required | Required |
| 8.3 | Required | Required | Required |
| 8.4 | Required | Required | Required |
| 8.5 | Required | Required | Required |

The table describes the intended future CI contract. It is not a claim of
tested compatibility. Until environments and CI exist, mark versions
`NOT TESTED`. Every PHP matrix job must run on 64-bit PHP:
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. Record
PHP version, `PHP_INT_SIZE`, OS, architecture, SAPI, and test results for each
job. A different integer size is an unsupported test environment and must
fail, not skip cryptographic tests.

## Test invariants

- Runtime source must parse on PHP 8.0.
- No test may use `eval()` or execute generated PHP source.
- Every malformed input must be rejected before VM execution.
- Private signing material must never be included in build artifacts.
- All Runtime Ed25519 verification uses the native PHP Sodium extension; no
  PHP-level, OpenSSL, WordPress compatibility, FFI, or custom fallback exists.
- Strict trust-key validation is performed separately from detached signature
  verification and must use the exact Native Sodium path in ADR-003.
- Request-scoped state must not leak between VM executions.
- Native imports must be allowlisted.
- Tests must use real source fixtures and inspect actual package bytes.

## Required fixtures

1. Minimal scalar function.
2. Namespace and alias resolution.
3. Class with constructor and methods.
4. Array and loop behavior.
5. Exception/catch/finally.
6. Closure and arrow function if approved.
7. Unsupported construct diagnostics.
8. WordPress action/filter and callback removal.
9. Corrupted and modified SPB.
10. Missing Runtime and missing package.

## Native Sodium compatibility and preflight

The customer Runtime requires the PHP `sodium` extension in the actual SAPI
that executes protected product code. Record results independently for PHP
8.0, 8.1, 8.2, 8.3, 8.4, and 8.5. For every version/SAPI combination, verify:

- `extension_loaded('sodium') === true`;
- `sodium_crypto_sign_verify_detached` and
  `sodium_crypto_sign_ed25519_pk_to_curve25519` exist, are internal, and
  `ReflectionFunction::getExtensionName()` returns `sodium`;
- `SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES === 32`,
  `SODIUM_CRYPTO_SIGN_BYTES === 64`, and `SODIUM_LIBRARY_VERSION >= 1.0.18`;
- RFC 8032 known-answer verification succeeds; altered message and altered
  signature fail; wrong signature/public-key lengths and malformed inputs
  fail through the controlled diagnostic path;
- all ADR-004 valid and invalid public-key vectors pass through the exact
  native key-validation path; and
- all 38 `y=p..2^255-1` encodings with both sign-bit variants, seven
  independently derived mixed-order `P_k=B+kT` vectors, and exact negative-
  zero/small-order vectors pass/fail through the Native conversion API; and
- the Runtime reaches the direct native verifier call with arguments in the
  order signature, message, public key.

The PHP extension does not expose
`sodium_crypto_core_ed25519_is_valid_point()` in PHP 8.0-8.5 source. The
candidate validation API is
`sodium_crypto_sign_ed25519_pk_to_curve25519()`, but its PHP documentation
describes conversion rather than strict validation. Its use is not approved
as satisfying ADR-004 until source review and exact-vector execution establish
canonical encoding, decoding, identity/small-order rejection, and
prime-order-subgroup membership on every supported native build. No PHP
validator may emulate an unavailable C API.

The repository's `tests/native-sodium` suite exercises the native conversion
and detached-verification APIs without adding Runtime code. It passed locally
on PHP 8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI with 13 tests /
282 assertions and one accurately reported skip per version: those builds
still load Native Sodium under `php -n`, so the no-Sodium subprocess case
cannot execute. The Native Sodium workflow explicitly requests the real
`sodium` extension and remains a separate, unexecuted GitHub Actions workflow.
These CLI results do not prove PHP-FPM/Apache availability or close the
strict-validation ADR-004 gate. The actual website/installer SAPI must be
checked separately. See `NATIVE-SODIUM-VALIDATION-EVIDENCE.md` for current
per-version statuses and limitations.

Preflight regression cases must prove:

1. Native Sodium present and operational is accepted.
2. Native Sodium absent is rejected.
3. Native Sodium absent while WordPress Sodium compatibility functions or
   classes are available is rejected without invoking those functions.
4. Userland functions with Sodium-like names never satisfy native-origin
   checks.
5. Native extension present but a required function or constant unavailable
   fails in a controlled manner.
6. Every preflight failure occurs before package bytecode execution and
   reports `SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED`.

The missing-extension and userland-shim subprocess case is a test-harness
simulation only. It is not evidence that production Runtime preflight or
bytecode gating exists; neither is implemented or authorized.

WordPress-specific cases include native Sodium enabled, WordPress
compatibility code loaded with native Sodium absent, multiple protected
products sharing Native Sodium, repeated Runtime initialization, and
operation without a dependency on WordPress's internal compatibility package.
No WordPress installation or actual WordPress compatibility implementation
has been exercised by the current evidence suite. Do not claim WordPress
interoperability until these integration cases run in a supported WordPress
environment.

## Custom Ed25519 public-key validator

The isolated custom validator tests are under `tests/custom-ed25519/`. They
are not a release gate and must not be used from Runtime until compatibility
and independent security review are complete. A deterministic prime-order
fixture originally failed `[L]P`; fixed-width subtraction underflow caused
the first divergence and has been corrected.

The custom suite uses checked-in deterministic public-key fixtures and has no
Sodium function dependency. It covers RFC positive vectors, existing negative
vectors, all 38 canonical-boundary encodings, negative-zero cases, small-order
and mixed-order fixtures, the upstream `090000...0000` vector, seven P_k
fixtures, wrong lengths, 1,000 deterministic 32-byte no-throw inputs, and
fixed-width field serialization/deserialization round trips, plus independent
base-point scalar and group-law properties. On PHP
8.0.30-8.5.13 CLI, the suite passed 12 tests / 1,148 assertions per version.
The independent Python affine oracle passed 190 field comparisons and
compared 326 scalar states for each of the failing fixture, two RFC keys,
seven mixed-order points, and the base point on every version. It also
independently classified all 32 deterministic keys. The dedicated workflow
is `.github/workflows/custom-ed25519-compatibility.yml`; current GitHub Actions
run `47519589856` passed all six PHP jobs at source commit
`66bf7e710bde4b38343425170e6c4425cd767e73`. Each job recorded Linux x86_64
CLI and `PHP_INT_SIZE=8`, passed 12 tests / 1,148 assertions, and ran the
independent oracle. A current PHP 8.5.13 CLI rerun also passed the suite,
field/scalar oracle, and fixture classifications.
The custom validator, field, and point entry points must reject execution
unless `PHP_INT_SIZE === 8`; no 32-bit jobs are permitted.

Cold-process/repeated validation measurements and source-derived operation
counts are recorded separately in `CUSTOM-ED25519-PERFORMANCE-REVIEW.md`;
they are not WordPress request measurements. Actual PHP-FPM, Apache request,
and WordPress results remain `NOT RUN`; see
`CUSTOM-ED25519-SAPI-VERIFICATION-PLAN.md`. Native Sodium's six-version CLI
suite passed in Actions run `47519589850` at the same commit, with libsodium
1.0.18 recorded in each environment artifact. No PHP-FPM, Apache request,
WordPress, or website-SAPI result exists. No custom signing or signature
verification is permitted. See
`CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md` for exact source
manifests, results, benchmarks, and architecture limitations.

## Native verification performance

Measure one signature and 1, 5, 10, and 20 separate protected packages using
the exact maximum ADR-002 canonical transcript (2,123 bytes). Record cold
and warm requests if a verification cache is later approved. Include PHP,
SAPI, libsodium, host, timing, repetitions, and memory method. Do not retain
Pure-PHP fallback benchmarks as current requirements. A cache may not replace
key validation, package digest checks, or signature verification.

## Minimum evidence

Every verification run must record command, environment, PHP version, result,
and relevant logs. A summary without reproducible output is insufficient.
