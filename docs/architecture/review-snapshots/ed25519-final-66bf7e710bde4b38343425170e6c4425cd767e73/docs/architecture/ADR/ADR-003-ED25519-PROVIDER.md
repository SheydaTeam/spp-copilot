# ADR-003: Native PHP Sodium for Ed25519 Verification

- **Status:** Proposed
- **Decision:** Native PHP Sodium selected by maintainer as the only permitted
  Runtime verification backend; approval evidence and sign-offs remain open
- **Evidence reviewed:** 2026-12-04
- **Scope:** Native Ed25519 verification, strict trust-key validation,
  Runtime preflight, and customer PHP extension requirements

## Context

SPB package signatures must be verified before protected bytecode can execute.
The customer Runtime targets PHP 8.0-8.5, ships with the protected product,
does not require Composer or a proprietary extension, and runs in the
customer's actual PHP SAPI. The maintainer selected the PHP `sodium` extension
as the sole permitted verification backend. Supported PHP environments are
64-bit only: `PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are
unsupported.

The VM and Runtime remain implemented in PHP, but the native PHP Sodium
extension is a mandatory customer-environment dependency. This does not change
the PHP 8.0-8.5 target, the no-Composer requirement, or the prohibition on an
SPP-specific native extension.

## Proposed decision

The Runtime directly invokes the native PHP Sodium APIs. It must not load,
bundle, or invoke `paragonie/sodium_compat`, `ParagonIE_Sodium_Compat`,
`paragonie/random_compat`, a Pure-PHP Ed25519 fallback, OpenSSL as an
alternative, FFI, or a custom cryptographic implementation. No other
verification backend is permitted.

For detached Ed25519 signatures, call the PHP API with the documented argument
order:

```php
sodium_crypto_sign_verify_detached(
    string $signature,
    string $message,
    string $public_key
): bool
```

The signature is the first argument, followed by the exact signed message,
then the raw public key. The function returns `true` only for a valid
signature and `false` for an invalid signature; malformed lengths and API
errors must be handled through the controlled Runtime diagnostic path.
Reference:
<https://www.php.net/manual/en/function.sodium-crypto-sign-verify-detached.php>

The same native verification function is required for SPB package
signatures, Runtime release manifests, release-key transitions, offline
recovery authorization, and offline Runtime update verification. Key IDs,
signature transcripts, key separation, and rotation remain specified in
ADR-002 and ADR-004.

## Native extension identity and preflight

Before any package signature verification or bytecode execution, Runtime
initialization must complete a mandatory Native Sodium preflight. It must
fail closed unless all of the following hold in the PHP process executing the
protected product. A separate architecture preflight must first verify
`PHP_INT_SIZE === 8` before protected package loading, trust-ring validation,
custom public-key validation, signature verification, or bytecode execution.
This architecture requirement applies to the custom component wherever it
executes and to every future customer Runtime that includes it.

1. `extension_loaded('sodium')` returns `true`. This distinguishes the native
   PHP extension from a userland compatibility layer.
2. Both `sodium_crypto_sign_verify_detached` and
   `sodium_crypto_sign_ed25519_pk_to_curve25519` exist.
3. `ReflectionFunction` confirms that both functions are internal and report
   extension name `sodium`. `function_exists()` by itself is not evidence of
   the native extension.
4. `SODIUM_CRYPTO_SIGN_BYTES` and
   `SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES` exist and equal 64 and 32,
   respectively.
5. `SODIUM_LIBRARY_VERSION` is available and reports libsodium 1.0.18 or
   later; this proposed minimum is required for the strict public-key validation
   behavior described below.
6. A native RFC 8032 known-answer self-test verifies successfully, and its
   modified-message counterpart is rejected. Any failure is a preflight
   failure.

The extension may be compiled into PHP or loaded as a shared extension. The
preflight must not invoke a sodium-like function before confirming the
extension and native function origins. This prevents a userland function
provided by WordPress or another package from satisfying the requirement.

The preflight result must be evaluated in the actual SAPI handling the
protected product. A successful CLI check does not establish that PHP-FPM,
Apache module PHP, or another web SAPI has Sodium enabled. The preflight must
complete before package verification and before any package bytecode can be
executed.

Deployment evidence must check the actual web SAPI's PHP version,
`PHP_INT_SIZE`, Native Sodium extension status, and required native function
availability and origins. A CLI result does not prove the configured
PHP-FPM/Apache SAPI is compatible.

### Failure and diagnostics

If the extension is absent, any required native function or constant is
missing, a function is not provided by extension `sodium`, the linked
libsodium version is too old, or the self-test fails, Runtime must:

- stop the protected execution path before package verification or bytecode
  execution;
- never try another provider or accept a userland Sodium-compatible function;
- return/report a controlled, actionable diagnostic without an uncontrolled
  undefined-function fatal;
- explain that the Native PHP Sodium extension is required in the website's
  active PHP SAPI, and advise the operator to have the hosting provider enable
  it or move the product to an environment that provides it.

The proposed stable Runtime diagnostic is
`SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED`. A repository search found no
conflicting Runtime diagnostic registry entry or existing code with this
identifier; the existing diagnostic list covers compiler diagnostics only.
ADR-012 and the Runtime diagnostic implementation must reserve and use this
code consistently. In WordPress, the Runtime integration should expose the
failure through its controlled product/Runtime error-reporting path, such as a
structured error result where the caller can handle it, rather than allowing
the failed protected include to proceed.

## WordPress interoperability

WordPress or another plugin may load a Sodium compatibility implementation
when the native extension is absent. Such a compatibility layer may define
global functions or classes that look like Sodium APIs. SPP does not
namespace, vendor, patch, load, or depend on WordPress's compatibility
package.

If `extension_loaded('sodium')` is false, SPP rejects protected execution even
when `sodium_crypto_sign_verify_detached()` or other sodium-like symbols are
available in userland. If the extension is present and the native-origin
checks pass, SPP calls the native extension directly. Multiple protected
products and repeated Runtime initialization share the PHP extension but
must not introduce mutable global provider state.

## Strict Ed25519 trust-key validation

ADR-004's strict key requirements remain unchanged. Successful signature
verification alone is not proof that a trust-ring key satisfies them.
Before a key is admitted to or used from a trust ring, the Runtime must verify
that it is exactly 32 bytes and meets all ADR-004 encoding and point
requirements: canonical compressed encoding, decodable point, non-identity,
not small order, and membership in the prime-order subgroup. Non-canonical
aliases must be rejected; no normalization or repair is allowed.

The exact PHP API investigation found:

- The PHP Sodium extension does **not** expose
  `sodium_crypto_core_ed25519_is_valid_point()` in PHP 8.0-8.5. The libsodium
  C API exists, and the PHP extension does expose
  `sodium_crypto_core_ristretto255_is_valid_point()`, but Ristretto validation
  is not Ed25519 point validation. No C API is callable from PHP unless PHP
  provides a wrapper.
- PHP does expose
  `sodium_crypto_sign_ed25519_pk_to_curve25519(string $public_key): string`.
  The wrapper requires 32 bytes and throws `SodiumException` when the
  conversion fails. The returned Curve25519 bytes must be discarded; this
  function is only a candidate trust-key validation gate, not a general
  validation API by documented contract.
- In the inspected conversion source, the validation sequence calls
  `ge25519_has_small_order()`,
  `ge25519_frombytes_negate_vartime()`, and
  `ge25519_is_on_main_subgroup()`. It does not explicitly call
  `ge25519_is_canonical()`. Therefore source review alone does not establish
  canonical-input rejection; direct tests must reject all encodings with
  `y >= p`, negative-zero encodings, and the ADR-004 vectors on every
  supported native build.
- libsodium 1.0.16's `ge25519_is_on_main_subgroup()` returned only whether
  the multiplied point's X coordinate was zero. That does not distinguish
  the identity from an order-2 point, so a mixed-order point whose
  `[L]A` result is order 2 can pass that predicate. Because the conversion
  path uses it, libsodium 1.0.16 is not an acceptable minimum.
- libsodium 1.0.18 checks both X=0 and Y=Z after multiplication, identifying
  the identity rather than any point with X=0. The proposed minimum is
  therefore raised to 1.0.18. This remains a proposed requirement pending
  actual matrix execution and exact validation-vector evidence.
- Official 1.0.20-FINAL, 1.0.21-FINAL, and 1.0.22 tags were inspected and
  still use the older `[L]P.X`/`[L]P.Y=[L]P.Z` shape. The 1.0.21 tag is not
  a source-level strict-validation fix. libsodium master contains a later
  Divide-and-Pair implementation; it is not present in 1.0.22 and cannot be
  used as evidence for an official 1.0.21/1.0.22 Runtime minimum.

The separate C API `crypto_core_ed25519_is_valid_point()` explicitly checks
canonical encoding, small order, decoding, curve membership, and subgroup
membership in the inspected 1.0.18 source, but it is not exposed as a PHP
function. It cannot be used directly by SPP. The detached signature verifier
also has separate behavior and is never a substitute for trust-key
validation.

PHP API documentation:

- <https://www.php.net/manual/en/ref.sodium.php>
- <https://www.php.net/manual/en/function.sodium-crypto-sign-ed25519-pk-to-curve25519.php>
- <https://www.php.net/manual/en/function.sodium-crypto-sign-verify-detached.php>

Implementation source references and exact PHP branch revisions, including
the 1.0.16 subgroup defect and 1.0.18 change, are recorded in
`docs/architecture/NATIVE-SODIUM-VALIDATION-EVIDENCE.md`.

### Local native-path evidence and limits

On the available local PHP 8.5.13 CLI with native Sodium and
`SODIUM_LIBRARY_VERSION=1.0.18`:

- `ReflectionFunction` reported both required functions as internal and from
  extension `sodium`.
- RFC 8032 §7.1 Test 1 passed native detached verification. A modified
  message and a modified signature were rejected.
- RFC 8032 §7.1 Test 2 also passed native detached verification.
- Both supplied RFC 8032 public keys passed the native conversion-based
  validation gate.
- The ADR-004 identity, order-2, non-canonical `y=p`, and canonical
  non-prime-subgroup `y=3` vectors were rejected by that gate.
- The evidence suite rejected all 38 encodings for `y=p..p+18` with both
  sign-bit values, both tested negative-zero encodings, invalid decompression,
  and the listed small-order encodings through the actual PHP API.
- Detached verification accepted RFC 8032 test vector 1 and rejected
  modified messages/signatures, non-canonical R/S encodings, wrong lengths,
  and the tested invalid public keys.

This is one local PHP/libsodium run, not the PHP 8.0-8.5 compatibility
matrix, not a substitute for testing the selected production builds, and not
an independent cryptographic audit. The repository has no PHP-level point
addition API with which to construct a dedicated mixed-order vector; the
existing canonical non-prime-subgroup vector is tested, while a distinct
mixed-order fixture and all-version execution remain open evidence. See the
evidence report for exact results and limitations.

The local PHPUnit harness passed 13 tests / 282 assertions. Its no-Sodium
subprocess case was skipped because the available PHP build loads Sodium even
with `php -n`. GitHub Actions run `47429039053` failed: PHP 8.0-8.3 could not
install the locked dependencies because `doctrine/instantiator` 2.2.0 requires
PHP `^8.4`, while PHP 8.4 and 8.5 each failed the required no-Sodium
subprocess test. No job passed. The harness is not a Runtime or WordPress
integration test. No production preflight, package verification, or bytecode
execution path exists to test.

## libsodium minimum and PHP compatibility

The proposed minimum linked libsodium version is 1.0.18. Version 1.0.16's
subgroup helper is insufficient for the strict contract. The exact deployed
extension must also expose the PHP APIs and size constants checked by
preflight.

PHP's official function reference lists the PHP Sodium APIs used here for PHP
8; the source for every PHP 8.0-8.5 branch contains both
`sodium_crypto_sign_verify_detached` and
`sodium_crypto_sign_ed25519_pk_to_curve25519`. Source/API availability is not
execution evidence. Hosting providers may omit or disable the extension, and
bundling Sodium with a PHP distribution does not prove that the selected
website SAPI loads it.

| PHP | Required environment evidence | Status in this review |
|---|---|---|
| 8.0 | Native extension in target SAPI; APIs/constants; libsodium >=1.0.18; RFC 8032 and malformed-input tests; strict-key vectors; exact Runtime path | Actions run `47519589850`: CLI suite passed (13 tests / 282 assertions; one no-Sodium subprocess skip), Linux x86_64, `PHP_INT_SIZE=8`, libsodium 1.0.18. Actual Runtime and website SAPI remain untested |
| 8.1 | Same evidence as PHP 8.0 | Same current Actions result and limits |
| 8.2 | Same evidence as PHP 8.0 | Same current Actions result and limits |
| 8.3 | Same evidence as PHP 8.0 | Same current Actions result and limits |
| 8.4 | Same evidence as PHP 8.0 | Same current Actions result and limits |
| 8.5 | Same evidence as PHP 8.0 | Same current Actions result and limits |

No PHP version may be claimed as Native Sodium-supported solely because
PHP's distribution bundles the extension. The build/release matrix must test
the actual linked extension and the SAPI used by the product.

## Build and customer Runtime boundary

The build environment may use Composer for existing build-time tooling. This
does not authorize adding Sodium Compat or another crypto library to the
Runtime build. The customer Runtime ships its own PHP source, needs no Composer
or shell, and requires only the customer's native PHP Sodium extension for
Ed25519 operations. No Sodium implementation is copied into the customer
Runtime.

## Performance and verification evidence

The previous Pure-PHP fallback benchmarks are superseded and are not current
architecture requirements. Native-only performance evidence remains
outstanding. Before acceptance, measure:

- one native detached verification;
- 1, 5, 10, and 20 separate protected packages;
- the exact maximum ADR-002 canonical transcript (2,123 bytes);
- cold and warm request paths if an approved verification cache is later
  introduced.

Record PHP version, SAPI, libsodium version, host, repetitions, timing method,
and memory measurements. A future cache must not bypass package integrity,
key validation, or signature verification requirements.

## Alternatives and superseded proposal

Native Sodium is mandatory under this proposal. The previous optional-native
plus `sodium_compat` v1.25.1 fallback proposal is superseded and rejected for
the customer Runtime; its dependency graph, vendoring plan, and performance
measurements are not active implementation options or acceptance criteria.
No replacement fallback is introduced.

## Consequences

- Protected products run only where the actual customer PHP SAPI has native
  Sodium, with the required functions, constants, and libsodium validation
  behavior.
- Hosting without the extension cannot execute protected code until the
  provider enables it or the customer moves to a compatible environment.
- There is no PHP-level or alternate-provider fallback.
- SPP does not require Composer on customer hosting and does not bundle an
  Ed25519 implementation.
- Strict public-key validation remains a separate required gate before
  detached signature verification.

## Tests required before approval

For each PHP version 8.0-8.5, test the actual Runtime code path and record
each result independently:

- prove `extension_loaded('sodium')` is true in the Runtime SAPI;
- prove both APIs are internal extension functions whose extension name is
  exactly `sodium`;
- prove required key/signature size constants are present and equal 32/64;
- prove the reported linked libsodium version is at least 1.0.18;
- run RFC 8032 known-answer vectors, invalid signature, modified message,
  wrong signature/public-key lengths, and malformed input cases;
- run every positive and negative ADR-004 public-key vector through
  `sodium_crypto_sign_ed25519_pk_to_curve25519()` and the exact Runtime key
  admission path;
- verify the package verifier calls
  `sodium_crypto_sign_verify_detached($signature, $message, $publicKey)` and
  no alternate provider;
- benchmark the exact maximum ADR-002 transcript and repeated package
  verification.

Preflight tests must cover:

1. Native Sodium present and operational: preflight succeeds.
2. Native Sodium absent: preflight fails with
   `SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED`.
3. Native Sodium absent while WordPress compatibility functions/classes are
   loaded: preflight still fails before invoking them.
4. Userland functions with Sodium-like names never satisfy native-origin
   checks.
5. Native extension present but a required function/constant is unavailable:
   preflight fails in a controlled manner.
6. Any preflight failure occurs before package bytecode execution.

WordPress interoperability tests must cover WordPress with native Sodium
enabled, WordPress's compatibility layer with native Sodium absent, multiple
protected products sharing the native extension, and repeated Runtime
initialization. Tests must not depend on WordPress's internal compatibility
package.

## Open dependencies before acceptance

1. Complete the Native Sodium execution and strict-key validation matrix on
   PHP 8.0-8.5 in the actual supported Runtime/SAPI environments.
2. Confirm production hosting requirements and provide customer-facing
   preflight and remediation instructions.
3. Complete Native Sodium performance measurements and record product
   release-engineering sign-off.
4. ADR-004 must remain Proposed until the strict key-validation matrix and
   its declared release-engineering dependencies are closed.

## Approval gate

This ADR remains Proposed. Native PHP Sodium is the maintainer-selected
direction, not an accepted implementation contract until the required
evidence and explicit approval are complete. No Runtime verifier,
preflight, package parser, trust-ring parser, or Phase 3 functionality is
authorized by this revision. Encryption remains disabled.

The maintainer-authorized custom public-key validator remains a separate
component. Native PHP Sodium is the sole detached-signature backend. The
custom implementation remains isolated and unintegrated. A reproducible
`[L]P` failure was traced to fixed-width field subtraction underflow and
corrected; local PHP 8.0-8.5 CLI regression/oracle tests now pass. Current
GitHub Actions run `47519589856` passed the six-version 64-bit custom matrix
at source commit `66bf7e710bde4b38343425170e6c4425cd767e73`. The separate
Native Sodium API suite passed run `47519589850` on the same commit. Actual
Runtime/SAPI evidence and independent cryptographic review remain open. The
architecture policy is explicitly
approved, but this does not change this ADR's Proposed status, establish the
Native Sodium strict-key contract, or authorize Runtime trust-ring integration.
