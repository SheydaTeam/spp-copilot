# Native Sodium Validation Evidence

## Scope and evidence boundary

This report preserves historical technical investigation of Native PHP
Sodium APIs. ADR-003 and ADR-004 were accepted by the maintainer on
2026-12-05: Native PHP Sodium is the sole detached-signature provider, and
the custom SPP validator is the separate strict public-key validation
component. The maintainer waived independent external cryptographic audit
under `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER` and accepts that risk; no external
audit occurred. This report does not authorize Phase 3. `sodium_compat`,
Pure-PHP signature verification, OpenSSL, FFI, and alternative providers are
excluded.

The Native Sodium workflow is
`.github/workflows/native-sodium-evidence.yml`. It defines PHP 8.0-8.5 jobs
and explicitly requires the Native Sodium extension. Its current Actions run
[`47519589850`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589850)
passed all six PHP jobs and four C-regression jobs at source commit
`66bf7e710bde4b38343425170e6c4425cd767e73`. The PHP artifacts record Linux
x86_64 CLI, `PHP_INT_SIZE=8`, Native Sodium loaded, and libsodium 1.0.18;
each job passed 13 tests / 282 assertions with one no-Sodium subprocess skip.
The C-regression jobs passed for libsodium 1.0.18-FINAL, 1.0.20-FINAL,
1.0.21-FINAL, and 1.0.22. The evidence suite also ran locally on
PHP 8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI. Each run passed
13 tests / 282 assertions with one accurately reported skip: these builds
still load Sodium under `php -n`, so a no-Sodium subprocess was unavailable.
A passing CLI run is not evidence that PHP-FPM, Apache, or another
customer/installer SAPI loads the extension.

Current fixture and harness integrity hashes (SHA-256), including the workflow
revision used by Actions run `47519589850`:

- `tests/native-sodium/fixtures/public-key-vectors.php`: `a31a9b705dcb9456321605b9d36d7ffec7c57679864777c19359016d3424de7e`
- `tests/native-sodium/NativeSodiumEvidenceTest.php`: `733d30b7f0235f187fc7b2778c76d5e306fa3de2ca09530ccc21426f3953bb9a`
- `tests/native-sodium/MaximumTranscript.php`: `74ccb6af9b06d666a43028f4e35d467c9f2b80e566dfff2a77b1ecc88b15f941`
- `tests/native-sodium/probe.php`: `c6b3fcb6802854db23ea460834b3bff19f8510b1acd3c8295927d3d56cd47070`
- `.github/workflows/native-sodium-evidence.yml`: `6286119b2d88ce4a32f32846513ab6d30cd27860cef9dc436ea20e0901a6ab1f`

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

The relevant helper is identical in libsodium 1.0.18 (`940ef42797...`,
1.0.18-RELEASE), 1.0.19 (`fb4533b0a...`), and 1.0.20
(`9511c982fb1d046470a8b42aa36556cdb7da15de`). It executes
`ge25519_mul_l(&pl,p)`, then requires `pl.X=0` and `pl.Y=pl.Z`. This is
different from the separately implemented, direct mixed-order-safe prime-
subgroup predicate now present on libsodium's stable/master source, which
uses the Edwards curve/torsion equations rather than only checking `[L]P`.
The old helper is the helper called by both conversion and
`crypto_core_ed25519_is_valid_point()` in these releases. The task's
conversion API is therefore exposed to the same old implementation issue:
source analysis cannot establish that the conversion path rejects every
mixed-order point merely because it calls `ge25519_is_on_main_subgroup()`.

This makes canonical and mixed-order behavior separate requirements.
Canonical encoding is enforced for noncanonical y values in the inspected
conversion path by `ge25519_frombytes_negate_vartime()`/field parsing;
noncanonical mixed-point data still requires a point decode and the same
subgroup helper. The old helper is not an explicit Ed25519 point-validity
API, and it is not enough source evidence to confirm ADR-004.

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

### Canonical 38-vector and mixed-order evidence

The 38 fixture encodings are the exact `y=p..p+18` values, p=2^255-19,
with sign 0 and sign 1 for each y. They are listed as exact 32-byte
hexadecimal strings in `fixtures/public-key-vectors.php`. On PHP 8.5.13/
libsodium 1.0.18, all 38 conversion calls were rejected. These are finite
exhaustive tests of the 19 allowed 255-bit y residues, not a proof of all
possible canonical encodings. These vectors passed on local PHP 8.0-8.5 CLI
builds, but independent source review remains necessary because the conversion
helper does not explicitly establish canonicality.

Independent Edwards25519 affine arithmetic validated a standard base point
B and order-8 torsion point T=the existing `26e895...fc05` small-order
encoding. For k=1 through 7, P_k=B+kT was independently calculated. The
derived canonical encodings are checked into the fixture at:

| k | torsion order in `[L]P_k` | exact P_k encoding |
|---:|---:|---|
| 1 | 8 | `55ae61520ca466adcc4ae4a32dc1633a5d749c64a5b50f136fc3469f27e48766` |
| 2 | 4 | `9bad33f580df7ecc49df5342bac8145d5bedc40f573d1b067f3c4ce449689a95` |
| 3 | 8 | `13661d745ad63221ca5da0456fa618713511dc60668aa464e55b09a20ff7fc9d` |
| 4 | 2 | `9599999999999999999999999999999999999999999999999999999999999919` |
| 5 | 8 | `98519eadf35b995233b51b5cd23e9cc5a28b639b5a4af0ec903cb960d81b7899` |
| 6 | 4 | `5252cc0a7f208133b620acbd4537eba2a4123bf0a8c2e4f980c3b31bb697656a` |
| 7 | 8 | `da99e28ba529cdde35a25fba9059e78ecaee239f99755b9b1aa4f65df0080362` |

The seven derived encodings are canonical, decode on the Edwards25519 curve,
and have non-zero prime-order times-torsion behavior:
`[L]P_k` is non-identity and each `[8][L]P_k` is identity. Their total orders
are 8L, 4L, 8L, 2L, 8L, 4L, and 8L respectively.

On PHP 8.5.13/libsodium 1.0.18, the native conversion API rejected all seven
derived vectors with `SodiumException`.

The task-supplied seven candidate strings are retained verbatim in the
fixture's `candidate_vectors_as_supplied` section for reproducibility. The
first candidate is 63 hexadecimal characters and is therefore not an exact
32-byte point. Several other supplied strings differ from the independently
derived encodings and could not all be independently validated as canonical
Edwards points. They are not silently substituted or relabeled. The
independently derived P_k set is the valid mixed-order gate.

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
| 8.0 | PASS (local CLI) | PASS (13 tests / 282 assertions) | Listed vectors pass locally; complete contract not confirmed | PASS (local vectors) | NOT RUN | NOT RUN |
| 8.1 | PASS (local CLI) | PASS (13 tests / 282 assertions) | Listed vectors pass locally; complete contract not confirmed | PASS (local vectors) | NOT RUN | NOT RUN |
| 8.2 | PASS (local CLI) | PASS (13 tests / 282 assertions) | Listed vectors pass locally; complete contract not confirmed | PASS (local vectors) | NOT RUN | NOT RUN |
| 8.3 | PASS (local CLI) | PASS (13 tests / 282 assertions) | Listed vectors pass locally; complete contract not confirmed | PASS (local vectors) | NOT RUN | NOT RUN |
| 8.4 | PASS (local CLI) | PASS (13 tests / 282 assertions) | Listed vectors pass locally; complete contract not confirmed | PASS (local vectors) | NOT RUN | NOT RUN |
| 8.5 | PASS (local CLI) | PASS (13 tests / 282 assertions) | Listed vectors pass locally; complete contract not confirmed | PASS (local vectors) | NOT RUN | NOT RUN |

PHP source inspection establishes API-wrapper availability, not that an
extension is built, enabled, and correctly linked in a release or hosting
environment. Every release candidate must test the actual PHP-FPM, Apache,
installer, or other SAPI that will execute protected products. CLI-only
success is insufficient.

### 1.0.21/1.0.22 findings and minimum-version assessment

The proposed 1.0.21 floor does **not** follow from the official tags
inspected: the official 1.0.20-FINAL, 1.0.21-FINAL, and 1.0.22 sources use
the older `ge25519_mul_l()`-plus-`fe25519_iszero(pl.X/Y/Z)` shape, not a
complete `crypto_sign_ed25519_pk_to_curve25519()` redesign. Exact inspected
commits are:

- libsodium 1.0.20-FINAL: `93a7d0d41fe2e32409b5d00386946f491750b7de`
- libsodium 1.0.21-FINAL: `3e7548c62f68909461a67f396be0494584a7aae4`
- libsodium 1.0.22: `77e1ce5d6dee871c49ef211222ba18ef0c486bda`

The conversion function in each tag calls
`ge25519_has_small_order()`,
`ge25519_frombytes_negate_vartime()`, and
`ge25519_is_on_main_subgroup()`. It does not call `ge25519_is_canonical()`
and does not expose a direct canonicality check. Therefore neither 1.0.21
nor 1.0.22 source establishes the independent canonical-encoding requirement
merely because point decoding fails or succeeds.

The upstream official regression point `090000...0000` is now included in
the fixture. It is also present in the upstream core-Ed25519 test vectors.
Actual C conversion calls returned `-1` (rejected) with locally built static
libsodium 1.0.20-FINAL, 1.0.21-FINAL, and 1.0.22. Local PHP 8.5.13/libsodium
1.0.18 also rejected it. These results support a stronger subgroup check
in the actual 1.0.18+ builds, but they do not prove rejection of every
mixed-order point.

The official libsodium master source contains commit
`c5717543ad05c70dcc97df7ea08b497d5afc2c86`
(`ed25519 subgroup membership: use the Divide-and-Pair method`). It replaces
the old `[L]P` result predicate with a direct Divide-and-Pair method and
is not present in the 1.0.22 tag. Requiring 1.0.21 is therefore not a source-
level substitute for this unreleased direct subgroup fix.

The previous P_k vectors are not valid evidence that 1.0.18 rejects all
mixed-order classes. Independent affine arithmetic showed that their `[L]P`
results have torsion orders 8, 4, 8, 2, 8, 4, and 8. The old helper can
detect these particular classes by seeing a non-identity `[L]P`; the
upstream `090000...0000` vector is a separate official regression case.
The P_k set omitted that critical case, but the P_k set has been retained
and expanded with the official vector. No claim is made that P_k or 09
exhausts all mixed-order points.

### Library-version reporting

PHP 8.0-8.5 register `SODIUM_LIBRARY_VERSION` in the Sodium module startup
and expose it as a string. The local PHP build returned `1.0.18`. PHP source
inspection found no separate PHP wrapper for the linked implementation;
the value is reported by libsodium's `sodium_version_string()`. A normal
`version_compare()` can compare dotted releases, but it cannot prove the
binary was not backported or patched: distribution vendors may return a
distro-prefixed string or retain the upstream version while backporting a
subgroup fix. The production preflight must test the actual loaded
`SODIUM_LIBRARY_VERSION`, native function origin, and regression behavior,
and must reject unknown/unparseable versions rather than inferring support
from package or CLI naming. This preflight is not implemented.

No hosting-wide availability survey was performed. A 1.0.21 minimum remains
an unratified deployment policy, and 1.0.21/1.0.22 are not sufficient alone
to establish strict mixed-order validation under this ADR's complete
contract.

## C. Strict validation conclusion

`STRICT_VALIDATION_NOT_CONFIRMED`

The existing 1.0.18 environment rejects the complete known fixture set,
including all 38 non-canonical encodings and the official 09 regression.
Locally built 1.0.20, 1.0.21, and 1.0.22 C probes also rejected 09. This is
evidence of a common Y/Z and exact-vector behavior, not evidence that
1.0.21 alone was the fix or that the conversion primitive rejects every
mixed-order point. The direct full subgroup fix is not in an official
1.0.21/1.0.22 tag inspected here.

`sodium_crypto_sign_ed25519_pk_to_curve25519()` is the only inspected
PHP-level Native Sodium candidate. The local 8.5.13 / libsodium 1.0.18 test
passed both accepted keys and all listed negative vectors, including all 38
non-canonical y/sign-bit encodings. Source review confirms conversion failure
for malformed point decoding and small-order/subgroup checks in 1.0.18, but
the conversion path does not explicitly call the canonical-encoding
predicate. The successful Actions run above confirms the defined Native
Sodium suite on six CLI versions; it does not establish the complete ADR-004
strict-validation contract, actual web-SAPI behavior, exhaustive
mixed-order rejection, or WordPress integration.

This is historical candidate-path analysis only: the Native Sodium point
conversion API is not the selected key-validation component. There is no PHP
binding for the libsodium C
`crypto_core_ed25519_is_valid_point()` function, and emulating it is
prohibited within the Native Sodium evidence path. The available evidence
does not establish that the selected Native PHP API is unsatisfiable, but it
also does not justify claiming that the full strict contract is met. A
separate custom public-key validator was implemented and is the selected
strict-validation component. It remains isolated and has not been integrated
into the Runtime or Trust Ring.

## D. PHP test, transcript, and performance evidence

Locally executed:

| Command | Observed result |
|---|---|
| `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml` | 13 tests, 282 assertions; passed; 1 no-Sodium subprocess test skipped because this PHP build still loads Sodium under `php -n` |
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
| First call | 38,142 ns, first invocation in the benchmark process |
| 1 verification per batch | 1,000 repetitions; 1,000 operations; 30,351,988 ns total; 30,352 ns average |
| 5 verifications per batch | 1,000 repetitions; 5,000 operations; 150,634,732 ns total; 30,127 ns average |
| 10 verifications per batch | 1,000 repetitions; 10,000 operations; 295,096,087 ns total; 29,510 ns average |
| 20 verifications per batch | 1,000 repetitions; 20,000 operations; 589,444,477 ns total; 29,472 ns average |
| Peak PHP memory | 2,097,152 bytes |
| Cache / phase | No application cache; first call measured separately, batches warm |
| Scope | PHP CLI API microbenchmark only; not Runtime/full-request performance |

The following failed run is historical and was superseded by the successful
current run `47519589850` listed above. The earlier Native Sodium workflow
was executed as GitHub Actions run
[`47429039053`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47429039053)
on `9dc733cc3540bff7b51fe7468dcf078f2ab4fd19`; the run failed. PHP 8.0-8.3
stopped during dependency installation because the lock selected
`doctrine/instantiator` 2.2.0, which requires PHP `^8.4`. PHPUnit 9.6 permits
either Instantiator `^1.5.0` or `^2`; adding the development-only root
constraint `doctrine/instantiator:^1.5` and locking version 1.5.0 resolves
that installation incompatibility without changing the customer Runtime
dependency model. A locked Composer install succeeded under PHP 8.0.30, and
platform checks passed on PHP 8.0-8.5.

The original PHP 8.4/8.5 test failure came from requiring a no-Sodium
subprocess even though those PHP builds load Sodium under `php -n`. The
test now reports that environment limitation as a skip. The Native Sodium
workflow still explicitly requests the real `sodium` extension, and the
local native-origin tests verify internal PHP extension functions; no
userland compatibility function is treated as Native Sodium. The current
workflow still does not execute the isolated custom validator.

### No-Sodium and WordPress interoperability boundary

The no-Sodium test is skipped when the PHP build still loads Sodium under
`php -n`; the skip is reported by PHPUnit and does not invalidate the
independent custom-validator workflow. The test only simulates the
native-origin preflight rule and a bytecode-execution sentinel; it is not
production Runtime behavior.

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

- **ADR-003:** **Accepted** by the maintainer on 2026-12-05. Native Sodium is
  the sole detached-signature provider. Runtime/SAPI tests that were not
  executed remain unverified; they are not reported as passed.
- **ADR-004:** **Accepted** by the maintainer on 2026-12-05. The custom SPP
  validator is the strict key-validation component. Independent audit was
  waived, not completed; the maintainer accepts the associated risk.
- **Phase 3:** **Blocked / Not Authorized.** No Runtime cryptographic code,
  Runtime preflight, package loader/VM behavior, or encryption was
  implemented or enabled.

## G. Custom validator implementation boundary

The separately authorized custom public-key validator remains isolated and
is not wired into package verification or Runtime trust rings. Its initial
deterministic prime-order fixture failure was traced to a field-subtraction
underflow that dropped a high zero byte. The field value is now restored to
32 bytes, with a durable regression. The independent Python affine oracle
classifies the exact fixture as a valid non-identity prime-order point and
compares each scalar state against the production implementation.

On PHP 8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI, the corrected
custom suite passes 12 tests / 1,148 assertions. A standalone arbitrary-
precision oracle passes 190 field comparisons, independently classifies 32
deterministic keys, and matches 326 scalar-operation states per point for
the failing fixture, two RFC keys, seven mixed-order vectors, and base point
on all six versions. Custom-validator GitHub Actions run `47519589856` passed
all six 64-bit CLI jobs. No independent external cryptographic audit has
occurred; the maintainer waived it and accepts the risk.

The custom validator remains unintegrated. Its current status is
`CUSTOM_VALIDATOR_IMPLEMENTED_TESTS_PASS`, based on the six-version run
`47519589856`. The validator remains unintegrated; this report does not
authorize a trust-ring gate or Phase 3. See
`CUSTOM-ED25519-SCALAR-MULTIPLICATION-INVESTIGATION.md` for exact
reproduction commands, arithmetic evidence, and limitations.
