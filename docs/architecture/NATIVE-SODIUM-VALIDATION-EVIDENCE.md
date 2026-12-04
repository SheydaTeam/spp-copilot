# Native Sodium Validation Evidence

## Scope and evidence boundary

This report records technical evidence for the maintainer-selected Native PHP
Sodium-only architecture. It does not implement Runtime cryptography, approve
ADR-003/004, or authorize Phase 3. `sodium_compat`, Pure-PHP, OpenSSL, FFI,
WordPress compatibility functions, shell-based verification, and custom
cryptography are excluded.

The Native Sodium workflow is
`.github/workflows/native-sodium-evidence.yml`. It defines PHP 8.0-8.5 jobs,
but no job has been run. Local execution is limited to PHP 8.5.13 CLI with
Native Sodium/libsodium 1.0.18. A passing CLI run is not evidence that
PHP-FPM, Apache, or another customer/installer SAPI loads the extension.

## A. PHP API capability

PHP API references: [Sodium function reference](https://www.php.net/manual/en/ref.sodium.php),
[Ed25519-to-Curve25519 conversion](https://www.php.net/manual/en/function.sodium-crypto-sign-ed25519-pk-to-curve25519.php),
and [detached verification](https://www.php.net/manual/en/function.sodium-crypto-sign-verify-detached.php).

PHP extension source was inspected in the `ext/sodium` source for each PHP
8.0-8.5 branch. The wrapper sources are:

- [PHP 8.0](https://github.com/php/php-src/blob/PHP-8.0/ext/sodium/libsodium.c)
- [PHP 8.1](https://github.com/php/php-src/blob/PHP-8.1/ext/sodium/libsodium.c)
- [PHP 8.2](https://github.com/php/php-src/blob/PHP-8.2/ext/sodium/libsodium.c)
- [PHP 8.3](https://github.com/php/php-src/blob/PHP-8.3/ext/sodium/libsodium.c)
- [PHP 8.4](https://github.com/php/php-src/blob/PHP-8.4/ext/sodium/libsodium.c)
- [PHP 8.5](https://github.com/php/php-src/blob/PHP-8.5/ext/sodium/libsodium.c)

| PHP-level function | PHP 8.0-8.5 source availability | Underlying operation | Exact observed/source behavior | ADR-004 requirements satisfied |
|---|---|---|---|---|
| `sodium_crypto_core_ed25519_is_valid_point()` | **Not available** in the inspected PHP 8.0-8.5 Sodium extension sources | libsodium C API `crypto_core_ed25519_is_valid_point()` exists | The C API explicitly checks canonical encoding, small order, decoding, curve membership, and main-subgroup membership. PHP does not provide a wrapper, so SPP cannot call it. | None through PHP; cannot be used as SPP's validator |
| `sodium_crypto_sign_ed25519_pk_to_curve25519()` | Available in each inspected PHP 8.0-8.5 extension source | libsodium C API `crypto_sign_ed25519_pk_to_curve25519()` | PHP wrapper requires a 32-byte input and raises `SodiumException` on conversion failure. libsodium 1.0.18's conversion path checks small order, point decoding, and main-subgroup membership before conversion. Its source does not explicitly call the canonical-encoding predicate. | Exact 32-byte length: satisfied by wrapper. Decode/small-order/subgroup: supported by source and the local vector tests. Canonical encoding: local exhaustive `y=p..2^255-1` tests pass, but source does not explicitly establish canonicality. Full cross-version and mixed-order evidence: not established. Therefore the complete contract is **not confirmed**. |
| `sodium_crypto_sign_verify_detached()` | Available in each inspected PHP 8.0-8.5 extension source | libsodium C API `crypto_sign_ed25519_verify_detached()` | PHP wrapper requires a 64-byte signature and a 32-byte public key; malformed lengths raise `SodiumException`. The native verifier returns `true` for a valid signature and `false` for invalid cryptographic inputs. Local tests cover RFC vectors, modified data, malformed signature encodings, and invalid keys. | Signature validity only. It does not independently establish trust-ring key validity and cannot replace pre-admission validation. |
| `sodium_crypto_core_ristretto255_is_valid_point()` | Present in the PHP Sodium API | libsodium Ristretto255 point validation | Validates Ristretto encodings, not compressed Edwards25519 public keys. | None; not an Ed25519 validator. |

Relevant libsodium source:

- [1.0.16 Ed25519 public-key conversion](https://github.com/jedisct1/libsodium/blob/1.0.16/src/libsodium/crypto_sign/ed25519/ref10/keypair.c)
- [1.0.18 Ed25519 public-key conversion](https://github.com/jedisct1/libsodium/blob/1.0.18/src/libsodium/crypto_sign/ed25519/ref10/keypair.c)
- [1.0.18 Ed25519 point validity C API](https://github.com/jedisct1/libsodium/blob/1.0.18/src/libsodium/crypto_core/ed25519/core_ed25519.c)
- [1.0.18 Ed25519 point and subgroup implementation](https://github.com/jedisct1/libsodium/blob/1.0.18/src/libsodium/crypto_core/ed25519/ref10/ed25519_ref10.c)
- [1.0.18 detached verification](https://github.com/jedisct1/libsodium/blob/1.0.18/src/libsodium/crypto_sign/ed25519/ref10/open.c)

The libsodium 1.0.16 subgroup predicate only tested whether the X coordinate
of `[L]A` was zero. That does not distinguish the identity from an order-2
point. In 1.0.18 it tests both X=0 and Y=Z for the identity. Consequently,
1.0.16 is not an acceptable minimum for ADR-004's prime-order-subgroup
requirement. The proposed minimum is 1.0.18; this proposal has not been
verified on every supported PHP distribution or SAPI.

### Direct local Native PHP API results

The local test suite called the actual PHP Sodium functions, confirmed
`extension_loaded('sodium')`, and confirmed through `ReflectionFunction`
that both required APIs are internal and provided by extension `sodium`.
The observed build reported PHP 8.5.13, CLI SAPI, and libsodium 1.0.18.

`tests/native-sodium/fixtures/public-key-vectors.php` contains the exact raw
hexadecimal inputs, expected outcome, rejection/acceptance reason, ADR-004
requirement reference, and API evaluated. The evidence suite's direct
`sodium_crypto_sign_ed25519_pk_to_curve25519()` results on this one build:

| Vector set | Count | Expected | PHP 8.5.13 CLI result |
|---|---:|---|---|
| RFC 8032 test 1 and test 2 public keys | 2 | Accept | Both accepted |
| ADR-004 identity, order-2, non-canonical `y=p`, canonical `y=3` outside the prime-order subgroup, negative-zero identity/order-2, and invalid decompression | 7 | Reject | All rejected |
| Listed small-order encodings | 7 | Reject | All rejected |
| Every encoded `y` value from `p` through `2^255-1`, with both sign-bit values (`y=p..p+18`) | 38 | Reject | All rejected |
| Wrong public-key lengths (31 and 33 bytes) | 2 | Reject | Both rejected |

The fixture intentionally retains overlapping edge vectors where a base ADR
vector is also a small-order or non-canonical encoding. A repeated second
probe process produced byte-identical JSON, including the individual native
API outcomes.

Detached verification accepted RFC 8032 §7.1 test vectors 1 and 2. It rejected
a modified message, modified signature, all-zero signature, non-canonical R
and S encodings, and the tested invalid public keys. Wrong 63/65-byte
signature and 31/33-byte public-key inputs raised `SodiumException`.
Successful verification was not used as trust-key validation evidence.

The candidate converter source does not explicitly invoke a canonicality
predicate. The local suite checked all 38 possible non-canonical encoded-y
values with both sign-bit settings, along with negative-zero and invalid
decompression cases, but only on the local 8.5.13 / libsodium 1.0.18 build.
The PHP API does not expose a point-addition operation for constructing a
separate mixed-order fixture, and no separate mixed-order vector is included.
Source and one-build tests therefore do not complete the required
PHP 8.0-8.5 validation evidence.

## B. PHP compatibility matrix

Only the following status values are used. `PASS` is limited to the exact
local PHP build and does not imply full product/SAPI support.

| PHP | Extension availability | Native detached verification | Strict public-key validation | ADR-004 negative vectors | WordPress interoperability | Actual CI execution |
|---|---|---|---|---|---|---|
| 8.0 | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| 8.1 | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| 8.2 | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| 8.3 | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| 8.4 | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| 8.5 | PASS (CLI only) | PASS (CLI only) | BLOCKED (local vectors pass; full contract and SAPI matrix unconfirmed) | PASS (local PHP API vectors) | NOT RUN | NOT RUN |

PHP source inspection establishes API-wrapper availability, not that an
extension is built, enabled, and correctly linked in a release or hosting
environment. Every release candidate must test the actual PHP-FPM, Apache,
installer, or other SAPI that will execute protected products. CLI-only
success is insufficient.

## C. Strict validation conclusion

`STRICT_VALIDATION_NOT_CONFIRMED`

`sodium_crypto_sign_ed25519_pk_to_curve25519()` is the only inspected
PHP-level Native Sodium candidate. The local 8.5.13 / libsodium 1.0.18 test
passed both accepted keys and all listed negative vectors, including all 38
non-canonical y/sign-bit encodings. Source review confirms conversion failure
for malformed point decoding and small-order/subgroup checks in 1.0.18, but
the conversion path does not explicitly call the canonical-encoding
predicate. No PHP 8.0-8.4 job, actual web SAPI, separate mixed-order vector,
or WordPress integration run has established the complete ADR-004 contract.

There is no PHP binding for the libsodium C
`crypto_core_ed25519_is_valid_point()` function, and emulating it is
prohibited. The available evidence does not establish that the selected
Native PHP API is unsatisfiable, but it also does not justify claiming that
the full strict contract is met. Do not add a custom validator or weaken
ADR-004 to bridge this evidence gap.

## D. PHP test, transcript, and performance evidence

Locally executed:

| Command | Observed result |
|---|---|
| `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml` | 10 tests, 152 assertions; passed; 1 no-Sodium subprocess test skipped because this PHP build still loads Sodium under `php -n` |
| Two independent `php tests/native-sodium/probe.php` processes followed by `diff` | Identical output; RFC 8032 vectors and all listed conversion outcomes matched |
| `php tests/native-sodium/benchmark.php` | Completed on PHP 8.5.13 CLI / libsodium 1.0.18 |

The transcript fixture verifies the Native PHP detached API with a 2,123-byte
message, checks a changed message, changed signature, and changed key-ID
field, and derives the key ID from the deterministic test public key. It is
an API-level transcript fixture, not a package parser or Runtime test. ADR-001
currently describes a four-byte section type while listing the five-byte
`CONST` identifier; this unresolved format inconsistency prevents this
harness from claiming that its generated transcript came from a structurally
valid maximum-section SPB package. A changed key-ID field rejection also does
not test trust-ring lookup of an unknown ID.

Local benchmark evidence (no extrapolation to other PHP versions):

| Measurement | Result |
|---|---|
| PHP / SAPI | 8.5.13 / CLI |
| libsodium | 1.0.18 |
| Host | AMD Ryzen 9 9900X 12-Core Processor; Linux 7.0.0-43-generic; x86_64 |
| Backend | Native `sodium_crypto_sign_verify_detached($signature, $message, $publicKey)` |
| Input | 2,123 bytes |
| First call | 33,723 ns, first invocation in the benchmark process |
| 1 verification per batch | 1,000 repetitions; 1,000 operations; 30,208,138 ns total; 30,208 ns average |
| 5 verifications per batch | 1,000 repetitions; 5,000 operations; 146,459,162 ns total; 29,292 ns average |
| 10 verifications per batch | 1,000 repetitions; 10,000 operations; 290,791,893 ns total; 29,079 ns average |
| 20 verifications per batch | 1,000 repetitions; 20,000 operations; 583,260,674 ns total; 29,163 ns average |
| Peak PHP memory | 2,097,152 bytes |
| Cache / phase | No application cache; first call measured separately, batches warm |
| Scope | PHP CLI API microbenchmark only; not Runtime/full-request performance |

The test workflow has not produced CI results or benchmark artifacts. No
results are claimed for PHP 8.0-8.4.

### No-Sodium and WordPress interoperability boundary

The local no-Sodium test is skipped because the local PHP process still loads
Sodium under `php -n`. The CI job sets
`NATIVE_SODIUM_EVIDENCE_CI=1` so the negative case fails rather than silently
skipping if the CI runner cannot start a no-Sodium process. That workflow is
not yet run. The test only simulates the native-origin preflight rule and a
bytecode-execution sentinel; it is not production Runtime behavior.

No WordPress installation or actual `sodium_compat` implementation was
loaded. The harness does not test WordPress with Native Sodium, WordPress
without Native Sodium, repeated initialization of protected products,
multiple products sharing the extension, or production bytecode gating.
These interoperability and no-execution assertions remain unverified; no
WordPress compatibility package was added or reused.

## E. Outstanding maintainer decisions

- **Independent cryptographic audit:** No explicit maintainer acceptance of
  proceeding without an independent audit is recorded.
- **Project license compatibility:** Project license compatibility has no
  recorded owner sign-off; no project-level license declaration was found in
  the inspected root files or Composer metadata.
- **Release Engineering:** The runbook remains Draft and unratified.
  Product-specific service/HSM, named roles, custody evidence, distribution
  and fingerprint channels, verification utility, customer support cohort,
  dates, and completed operational exercises are not supplied.
- **Native PHP API limitation:** PHP exposes no Ed25519 point-validity
  function. The conversion API's full satisfaction of canonical encoding,
  subgroup requirements, and all supported native builds is unconfirmed.
  This is a technical evidence blocker, not proof that the API is
  unsatisfiable.
- **Product-specific deployment decision:** The maintainer selected Native
  Sodium as mandatory, but Release Engineering/Product must still ratify the
  minimum linked libsodium version, supported hosting/SAPI requirement,
  customer preflight/remediation instructions, and deployment acceptance
  evidence.

Release Engineering's outstanding values and owners are itemized in
`docs/RELEASE-ENGINEERING-KEYS-AND-RUNTIME-UPDATES.md`.

## F. ADR readiness

- **ADR-003:** **Blocked**; remains Proposed pending the PHP 8.0-8.5 and
  actual-SAPI matrix, complete strict-validation evidence, performance
  evidence, independent-audit risk decision, license sign-off, and explicit
  maintainer approval.
- **ADR-004:** **Blocked**; remains Proposed pending complete strict-key
  evidence, Release Engineering ratification, product-specific procedures,
  and implementation-facing ring/rotation tests after authorization.
- **Phase 3:** **Blocked / Not Authorized.** No Runtime cryptographic code,
  Runtime preflight, package loader/VM behavior, or encryption was
  implemented or enabled.
