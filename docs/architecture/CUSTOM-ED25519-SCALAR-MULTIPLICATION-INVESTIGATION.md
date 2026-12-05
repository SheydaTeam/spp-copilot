# Custom Ed25519 Scalar-Multiplication Investigation

**Status:** Root cause repaired; PHP 8.0–8.5 compatibility matrix passes;
independent security review remains open
**Scope:** Isolated custom public-key validator only. No Runtime, Package
Loader, trust-ring, signature-verification, or Phase 3 integration was made.

## Current evidence update — 2026-12-05

The prior statements below that the workflow was absent from GitHub and had
not run describe the earlier worktree state. Current Actions run
`47519589856` passed all six PHP 8.0–8.5 jobs at commit
`66bf7e710bde4b38343425170e6c4425cd767e73`, with Linux x86_64 CLI and
`PHP_INT_SIZE=8` recorded in each artifact. The current immutable review
snapshot and exact evidence references are in
`CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md`. No independent
cryptographic review has started.

## Reproduction and original fixture

On PHP 8.5.13 CLI, the original command
`vendor/bin/phpunit --configuration tests/custom-ed25519/phpunit.xml`
reported 7 tests / 1,081 assertions, with one failure at
`Ed25519PublicKeyValidatorTest.php:27`. The failure was deterministic across
two repeated focused executions.

The test generated the failing public key independently of the custom SPP
point arithmetic:

```php
$seed = hash('sha256', 'SPP strict validation fixture 6', true);
$keyPair = sodium_crypto_sign_seed_keypair($seed);
$publicKey = sodium_crypto_sign_publickey($keyPair);
```

Reproduction command:

```sh
php -r '$seed=hash("sha256","SPP strict validation fixture 6",true); $kp=sodium_crypto_sign_seed_keypair($seed); echo bin2hex($seed),"\n",bin2hex(sodium_crypto_sign_publickey($kp)),"\n";'
```

The exact SHA-256 seed bytes are
`8a325db9d7950c47ada9cb61961366d720c2908be84022a0ae9f39f71908b036`.
The original 32-byte public-key encoding, preserved in the regression test,
is:

```text
016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f87
```

No expected fixture result or existing negative fixture was changed.

## Independent mathematical classification

`tests/custom-ed25519/independent_oracle.py` implements Ed25519 decoding,
addition, and scalar multiplication using Python arbitrary-precision integers
and affine Edwards formulas. It does not use the production byte arithmetic,
extended coordinates, point-addition formulas, or scalar-multiplication code.

Command:

```sh
python3 tests/custom-ed25519/independent_oracle.py
```

For the failing encoding, the oracle reported:

- Input length: exactly 32 bytes.
- Encoded y bytes: `016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f07`
  (the high bit of the final byte is the sign bit, set to 1).
- Canonical y: yes, `y < p`.
- Decoded x bytes:
  `bf6c64cca097131fff581ff7b2cdcd8b04f4953757dc833dd4c2ddbd36d20127`.
- Decoded y bytes:
  `016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f07`.
- Curve equation `-x² + y² == 1 + d*x²*y² (mod p)`: true.
- Canonical re-encoding: byte-for-byte identical to the input.
- Identity: no.
- Exact `[L]P == identity`: yes.
- Classification: non-identity prime-order subgroup point.

The first-point extended representation is `(X,Y,Z,T)=(x,y,1,x*y mod p)`;
the independent oracle and production decode agree on the affine coordinates.
The development trace also verifies nonzero Z and `X*Y == Z*T mod p` at each
recorded scalar operation.

## First divergence and root cause

The production scalar is the exact little-endian `L`:

```text
edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010
```

Its mathematical value is
`2^252 + 27742317777372353535851937790883648493`. Production processes bits
252 down through 0, least-significant bit first within each byte. It does not
reduce `L` modulo `L`.

The first divergence occurs while doubling the accumulator at scalar bit 116.
The extended-coordinate input is:

```text
X = 3f3e9e75270092b913c9d923475544b7f946e66addf5d6076c8934f7cbb5ef16
Y = 5f639f5896c484def7720603338fe194842600d7efd3dc529f5059f5df30831f
Z = 62ce5e33c1703c4948496762bbd4414449c1d9908c2b98d1a06a66c7e379e41d
T = fcf58ec6e127af46997e6794b0d332ec70b964af990c12d06f0dfbc08a1b6574
```

The coordinate invariant holds for that input. The doubling formula's
invariant products are both
`f7a324b44a1eebb267f4fcc40fb1457290afb14778b8d33e4c468ac921023360`,
and Z is non-zero. The doubling intermediates, in fixed-width little-endian
hexadecimal, are:

```text
A = c16c3dac3052993961dbd6d53c0d245ad9503bf3237d3c7ed50f9bf93fad6a7f
B = e9fccf7c5bcb450500adcae97bd13a231b0f0212055f8b790629c41fc7b53600
C = 1f8c459a23ab82bba0523645320ef991b1c9804a01419ae90a886c2a9cfb0f08
D = 51cb86dbec9ebb59b11eaa7649947aa0033a98d30f52e3a15f9b651a1c792272
E = B - A
F = 323f4141c9f3389e10cc73311786810e527017890e1149b85413f9ef7f7d126a
G = 7057cc75104a3e155271e0bb7ba27332b503191e11937d8b6a23d244b874327a
H = aa690d298c1ddf3e6188a1bfb8de5e7df45f3d0529dcc7f7db385f190763a17f
```

Independent modular arithmetic agrees with A, B, C, D, F, G, and H. The
production value of `E = B - A` is only 31 bytes:

```text
expected E (32-byte LE): 159092d02a79accb9ed1f3133fc416c941bec61ee1e14efb301929268708cc00
production E (31-byte):  159092d02a79accb9ed1f3133fc416c941bec61ee1e14efb301929268708cc
```

The high zero byte is significant to the fixed-width representation. The
underflow branch of `Ed25519Field::subtract()` (line 125) called `addRaw()`
(line 239), whose variable-width result intentionally trims high zero bytes
for raw arithmetic. It did not restore the 32-byte field width. The next
`multiply()` passed that 31-byte value to `normalizeCanonical()`, which maps
non-32-byte inputs to zero. Consequently production calculated `X3=0`;
independent arithmetic calculated:

```text
X3 = bec0eebd42e6dcf1e8023c76c482fd27537edf15ba7851c5158628a9a522f344
```

After this doubling, production affine x was zero while the oracle x was
`22b2237fdf80da5d95725c3568c39d5ccb1e65a27be66cb086ecaad52dd90024`;
both y values were
`6f9583ab4ae713f33210889781237d8ea2d0e52cd7fcf43b7ffb1fba62d15621`.
The first failure is therefore a field-subtraction representation defect,
not scalar byte order, bit traversal, scalar reduction, or the extended
addition formula.

The smallest correction is in `Ed25519Field::subtract()`: right-pad the
underflow result returned by `addRaw()` to 32 bytes. No scalar, curve
constant, point formula, validation rule, or expected classification changed.

Existing tests missed this because the field test did not assert subtraction
or multiplication despite its name, and its arithmetic inputs did not cover
an underflow whose result has a zero most-significant byte. Positive RFC
vectors and malformed-point cases did not trigger this exact intermediate
field representation.

## Regression and independent comparisons

`tests/custom-ed25519/Ed25519PublicKeyValidatorTest.php` now contains:

- A named regression that derives and pins the exact deterministic public key
  and requires validator acceptance.
- A field subtraction regression requiring the exact 32-byte result above.
- Explicit add, subtract, and multiply assertions for its fixed reference
  cases.

`tests/custom-ed25519/Ed25519PointArithmeticTest.php` checks base-point
scalar multiples `[0]B`, `[1]B`, `[2]B`, `[3]B`, `[8]B`, `[L-1]B`, `[L]B`,
and `[L+1]B` against coordinates emitted by the independent affine oracle.
It also checks identity, inverse, commutativity, associativity, addition, and
doubling relations. The failing public key's exact `[L]P` is exercised
directly.

The development-only `scalar-trace.php` emits each production doubling/add
state and rejects zero Z or an invalid extended-coordinate invariant. It is
not part of the production API. Run the independent boundary, field, and
per-step scalar checks with:

```sh
python3 tests/custom-ed25519/independent_oracle.py \
  --compare-field \
  --compare-production
```

For the full stored RFC and mixed-order set, append the following options to
that command:

```sh
--key d75a980182b10ab7d54bfed3c964073a0ee172f3daa62325af021a68f707511a \
--key 3d4017c3e843895a92b70aa74d1b7ebc9c982ccf2ec4968cc0cd55f12af4660c \
--key 55ae61520ca466adcc4ae4a32dc1633a5d749c64a5b50f136fc3469f27e48766 \
--key 9bad33f580df7ecc49df5342bac8145d5bedc40f573d1b067f3c4ce449689a95 \
--key 13661d745ad63221ca5da0456fa618713511dc60668aa464e55b09a20ff7fc9d \
--key 9599999999999999999999999999999999999999999999999999999999999919 \
--key 98519eadf35b995233b51b5cd23e9cc5a28b639b5a4af0ec903cb960d81b7899 \
--key 5252cc0a7f208133b620acbd4537eba2a4123bf0a8c2e4f980c3b31bb697656a \
--key da99e28ba529cdde35a25fba9059e78ecaee239f99755b9b1aa4f65df0080362
```

The Python oracle compares 190 field boundary/deterministic-random cases,
including all byte-limb boundaries, p and p+1, the maximum 255-bit input,
maximal products, selected inversions, and modular exponentiation cases. It
then compares every production double/add affine result for `[L]P` on the
failing fixture, both RFC keys, all seven stored mixed-order fixtures, and the
standard base point: 326 operation states per point matched. The oracle
classifies the RFC keys as non-identity prime-order points and the seven
mixed-order fixtures as non-identity points for which `[L]P != identity`.

The complete custom PHPUnit suite preserves the existing 38 non-canonical
encodings, negative-zero cases, malformed inputs, small-order points, seven
mixed-order vectors, and deterministic 1,000-input no-throw check. The suite
also requires acceptance of the RFC and generated valid keys.

## Before/after results and compatibility

| Check | Before correction | After correction |
|---|---:|---:|
| Original custom suite | 7 tests / 1,081 assertions; 1 failure | 11 tests / 1,116 assertions in the initial corrected suite |
| Focused key and field regressions | Did not exist | Fail before fix; pass after fix |
| Independent field cases | Prior untracked 100-case result only | 190 cases pass |
| Independent scalar trace | Fails at bit 116 doubling | 326 states match for each of 11 points |

The initial local suite commands were:

```sh
php8.3 vendor/bin/phpunit --configuration tests/custom-ed25519/phpunit.xml
vendor/bin/phpunit --configuration tests/custom-ed25519/phpunit.xml
```

The independent comparison was run with the default PHP executable (8.5.13)
and with `--php php8.3` (8.3.6), using the same 190 field cases and all 11
point inputs listed above.

## Compatibility completion update

The fixed deterministic public keys are now stored in
`tests/custom-ed25519/fixtures/deterministic-public-keys.json`, so the custom
suite no longer calls Sodium to generate keys. The original seed and
public-key bytes for fixture index 6 are unchanged. The current suite passes
12 tests / 1,148 assertions on each local PHP CLI build:

| PHP | `PHP_INT_SIZE` | OS / architecture / SAPI | Custom suite | Independent field/scalar oracle |
|---|---:|---|---|---|
| 8.0.30 | 8 | Linux / x86_64 / CLI | PASS, 12 / 1,148 | PASS, 190 field cases; 11 traces |
| 8.1.34 | 8 | Linux / x86_64 / CLI | PASS, 12 / 1,148 | PASS, 190 field cases; 11 traces |
| 8.2.36 | 8 | Linux / x86_64 / CLI | PASS, 12 / 1,148 | PASS, 190 field cases; 11 traces |
| 8.3.6 | 8 | Linux / x86_64 / CLI | PASS, 12 / 1,148 | PASS, 190 field cases; 11 traces |
| 8.4.28 | 8 | Linux / x86_64 / CLI | PASS, 12 / 1,148 | PASS, 190 field cases; 11 traces |
| 8.5.13 | 8 | Linux / x86_64 / CLI | PASS, 12 / 1,148 | PASS, 190 field cases; 11 traces |

Each oracle run classifies all 32 deterministic public keys independently
and compares 326 scalar states for the original fixture, two RFC vectors,
seven mixed-order fixtures, and the base point. The same 190 boundary and
deterministic-random field cases ran on all six PHP versions.

The dedicated GitHub Actions workflow is
`.github/workflows/custom-ed25519-compatibility.yml`. GitHub `main` does not
contain this uncommitted workflow; `gh workflow run` returned HTTP 404. No
custom remote job, workflow URL, or uploaded CI artifact exists. The prior
Native Sodium workflow
[`47429039053`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47429039053)
failed on base commit `9dc733cc3540bff7b51fe7468dcf078f2ab4fd19`. PHP
8.0-8.3 dependency installation failed because the lock selected
`doctrine/instantiator` 2.2.0 (`php ^8.4`); the development-only root
constraint now pins `^1.5` and the lock selects 1.5.0. The independent
Native Sodium no-Sodium subprocess test now reports a skip when Sodium remains
loaded under `php -n`; Native Sodium itself remains explicitly required by
its separate workflow. Neither Native Sodium nor custom-validator evidence
is a formal cryptographic audit.

All six local PHP builds were 64-bit Linux x86_64 CLI. The maintainer
subsequently approved the product policy: PHP 8.0–8.5 on 64-bit PHP only;
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. The
validator has an explicit guard, and field/point operations enforce the same
condition before cryptographic calculations. The byte coefficient maximum
is 2,080,800 and the carry remains below 8,200, but these bounds do not imply
32-bit support. The guard is a product requirement.

The current compatibility, benchmark, reproducibility, and security-review
handoff is in `CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md`. The
earlier `CUSTOM-ED25519-INDEPENDENT-REVIEW-PACKAGE.md` is historical.

## Remaining limitations

- The 190 independent field cases and selected group/scalar properties are
  strong regression evidence, not exhaustive proof over all field elements.
- GitHub Actions run `47519589856` passed the six-version 64-bit matrix at
  the recorded source revision. Supported deployment SAPIs remain unverified.
- No 32-bit runtime was tested because PHP 32-bit is unsupported.
- The maintainer waived independent external cryptographic audit under
  `EXTERNAL_AUDIT_WAIVED_BY_MAINTAINER` and accepts the unaudited-validator
  risk. No audit was performed and there are no external findings.
- Native Sodium is the sole detached-signature provider; this custom
  validator is the separate strict key-validation component. It remains
  isolated and is not integrated into Runtime, Package Loader, or trust rings.

Final status:
`CUSTOM_VALIDATOR_IMPLEMENTED_TESTS_PASS`.
