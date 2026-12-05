# Custom Ed25519 Validator — SAPI Verification Plan

**Status:** CLI evidence available; PHP-FPM, Apache request execution, and
WordPress interoperability remain unverified.

## Required deployment architecture

The supported PHP versions are 8.0–8.5 on 64-bit PHP only.
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. This
requirement applies to the actual PHP SAPI executing the protected product;
CLI success does not prove that PHP-FPM or Apache uses a compatible PHP
version, integer size, extension set, or build.

Future deployment verification must record, from the website's actual SAPI:
PHP version/build, `PHP_INT_SIZE`, OS, architecture, SAPI, Native Sodium
extension status, and availability/origin of required Native Sodium
functions. Do not publish a public `phpinfo()` page. Use a restricted,
temporary diagnostic or provider-side check and remove it afterward. Ask the
hosting provider to confirm the configured web pool or Apache module, not
merely the CLI binary. Do not assume that a shared-hosting provider supports
all required configurations.

The future Runtime must reject before loading a protected SPB package,
validating the trust ring or a custom Ed25519 public key, verifying a
detached signature, or executing protected bytecode when
`PHP_INT_SIZE !== 8`. The proposed diagnostic is
`SPP-RT-PLATFORM-64BIT-REQUIRED`; it is not an existing registered code.
This plan does not implement that Runtime preflight.

## Current execution update — 2026-12-05

- Custom Ed25519 Actions run
  [`47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856)
  passed all six PHP 8.0–8.5 jobs at commit
  `66bf7e710bde4b38343425170e6c4425cd767e73`. Each job recorded Linux x86_64,
  CLI SAPI, `PHP_INT_SIZE=8`, 12 tests / 1,148 assertions, zero skips or
  failures, plus the independent oracle results.
- Native Sodium Actions run
  [`47519589850`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850)
  also passed all six PHP CLI jobs at that commit. Artifacts record Linux
  x86_64, `PHP_INT_SIZE=8`, Native Sodium loaded, and libsodium 1.0.18.
- No PHP-FPM, Apache request, WordPress, or other web-SAPI workflow exists.
  CLI test success does not establish that the website's PHP process uses a
  compatible architecture, PHP version, or Sodium extension.
- The prior custom-validator run `47515256657` is historical evidence for
  its recorded commit and is superseded by the current run above.

The validator must be exercised in the PHP process that serves the product.
CLI results do not prove that web SAPIs load the same PHP build, extensions,
configuration, integer width, or source. This plan does not implement the
Runtime Native Sodium preflight.

## Evidence currently available

| Environment | Result | Limits |
|---|---|---|
| PHP 8.0–8.5 CLI | Current Custom Ed25519 Actions run: 12 tests / 1,148 assertions per version, no skips; Linux x86_64, `PHP_INT_SIZE=8`; independent oracle passed | CLI only; no web-SAPI evidence |
| PHP 8.0–8.5 CLI with Native Sodium | Current Native Sodium Actions run: 13 tests / 282 assertions per version, one no-Sodium subprocess skip; Linux x86_64, `PHP_INT_SIZE=8`, libsodium 1.0.18 | Does not establish web-SAPI availability or production preflight |
| Apache PHP module | `apache2ctl -M` lists `php_module` and `mpm_prefork_module` | Module availability is not an executed request-level test |
| PHP-FPM | No PHP-FPM executable found in the inspected environment | Not run |
| WordPress | WP-CLI is unavailable and no WordPress integration environment was used | Not run |
| PHP built-in `cli-server` | A temporary request probe was attempted, but the request could not connect over loopback | Not run |

No PHP-FPM, Apache-request, or WordPress test is marked PASS. The Native
Sodium suite's single skip means the no-Sodium subprocess condition was not
reproduced on the local PHP build; it is not evidence that production missing-
Sodium handling works.

The local PHP 8.5.13 CLI did confirm the real Sodium extension was loaded,
both required functions were internal and provided by `sodium`, the size
constants were 32/64, and the linked libsodium version was 1.0.18. The
no-Sodium failure path was not exercised because `php -n` still loaded Sodium
in this environment.

## Required matrix

For each supported PHP version, run the exact same source and deterministic
fixtures in each deployed SAPI:

1. CLI, for command-line checks and the independent arithmetic/oracle suite.
2. PHP-FPM, using the same pool/configuration class as the target website.
3. Apache PHP module, where that hosting model is supported.
4. WordPress executing through each supported web SAPI.

Each artifact must record the Git commit plus source-manifest digest, PHP
version and build, `PHP_INT_SIZE`, OS, architecture, SAPI, loaded ini files,
extension list relevant to Sodium, test command, counts, failures/skips, and
raw output. An unavailable SAPI must be recorded as `NOT RUN` with the
environment limitation.

For customer/hoster verification, compare the CLI probe with an equivalent
restricted check executed through the site's configured PHP-FPM pool or
Apache PHP module. Record `PHP_VERSION`, `PHP_INT_SIZE`, `PHP_SAPI`,
`extension_loaded('sodium')`, and `function_exists()` for
`sodium_crypto_sign_verify_detached` and
`sodium_crypto_sign_ed25519_pk_to_curve25519`; verify both functions are
internal and provided by the `sodium` extension. A command run with CLI PHP
is not evidence about the web SAPI.

## Validator checks

Run the PHPUnit suite, deterministic field/property/fuzz cases, and
independent affine oracle from the same source revision in each available
SAPI. At minimum verify the positive vectors, noncanonical encodings,
negative-zero cases, small-order and mixed-order points, exact `[L]P`
contract, original subtraction-underflow fixture, fixed-width
serialization/deserialization case, and the 1,000 deterministic malformed
inputs. Compare classification and scalar states against the independent
oracle; any disagreement fails the matrix.

Do not treat `php -S`/`cli-server`, even if tested, as evidence for FPM,
Apache module PHP, or WordPress.

## Native Sodium boundary checks

In the actual protected-product SAPI, verify all of the following before
relying on a Sodium API:

- `extension_loaded('sodium') === true`.
- Both `sodium_crypto_sign_verify_detached` and
  `sodium_crypto_sign_ed25519_pk_to_curve25519` exist.
- `ReflectionFunction` reports both functions as internal and provided by the
  `sodium` extension.
- Required constants and the minimum linked libsodium version meet ADR-003.
- The native RFC known-answer test succeeds and altered message/signature
  cases fail.
- With the native extension absent, startup follows a controlled fail-closed
  diagnostic before signature verification or bytecode execution.
- Sodium-like userland functions cannot satisfy the native-extension checks.

The controlled missing-extension and userland-shim checks are not production
Runtime evidence until the Runtime preflight exists and is exercised. Do not
add that preflight in this task.

## WordPress checks

In an isolated supported WordPress environment, test the actual plugin
bootstrap and request path with native Sodium present, and a controlled
missing-Sodium environment. Confirm repeated initialization, multiple
products, error propagation, and that WordPress/userland compatibility
functions do not bypass native-extension identity checks. Do not run these
cases against a live customer site or claim interoperability from CLI tests.

## Current source identity

The inspected base commit is
`9dc733cc3540bff7b51fe7468dcf078f2ab4fd19`; the worktree is dirty. The
previous review manifest is
`CUSTOM-ED25519-INDEPENDENT-REVIEW-SHA256SUMS` with digest
`664cca930b864602cedff57535714377d47b91f6c2b76785ecbc08b52012ea3b`.
That manifest does not replace an immutable Git revision and does not include
all design documents. See the independent review package for the complete
source-snapshot manifest and CI status.
