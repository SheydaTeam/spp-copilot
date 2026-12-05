# Custom Ed25519 Validator — Performance Review

**Status:** Local CLI measurements complete; request-level performance is
unverified. No optimization or cache was implemented.

The approved product policy supports PHP 8.0–8.5 on 64-bit PHP only.
`PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported. All
measurements below used 64-bit PHP and do not imply 32-bit support.

## Benchmark method and scope

`tests/custom-ed25519/performance-review-benchmark.php` uses the same fixed
prime-order fixtures and validator source for 1, 2, 3, 5, 10, 20, and 32
entries on PHP 8.0.30-8.5.13. It records Linux, x86_64, `PHP_INT_SIZE=8`,
and CLI for each build.

- Cold: two fresh PHP child processes per entry count. Wall time includes
  the `exec()` shell launch, process startup, Composer autoload, fixture
  loading, and validation; the child separately times validation only.
- Repeated: two full rounds per entry count in one already-started PHP
  process, after autoload and fixture loading. This is not a cache: every call
  recomputes decode and exact `[L]P`.
- Memory: `memory_get_peak_usage(true)` for the cold child and warm parent.
  It is PHP allocator peak, not whole-process RSS.
- Timing uses `hrtime(true)`. Results are local measurements, not FPM,
  Apache, WordPress, production hardware, or end-to-end request measurements.

## Results

Entry-count order in every vector is **1, 2, 3, 5, 10, 20, 32**. Cold wall
and cold validator-body values are average batch seconds for one batch at
that size. Warm totals are for two repeated batches. All times are seconds;
each vector aligns positionally with the entry-count order above. Peak memory
was 2,097,152 bytes for both cold and warm runs at every size and PHP version.

| PHP | Cold process wall, total batch seconds | Cold process wall, average seconds/key | Cold validator-body total batch seconds |
|---|---|---|---|
| 8.0.30 | 0.147664, 0.288233, 0.430122, 0.731002, 1.422332, 2.883465, 4.529676 | 0.147664, 0.144116, 0.143374, 0.146200, 0.142233, 0.144173, 0.141552 | 0.142254, 0.282686, 0.424367, 0.725182, 1.416674, 2.877603, 4.523930 |
| 8.1.34 | 0.145719, 0.285759, 0.424717, 0.707811, 1.415113, 2.783739, 4.462984 | 0.145719, 0.142879, 0.141572, 0.141562, 0.141511, 0.139187, 0.139468 | 0.139789, 0.280090, 0.418938, 0.701900, 1.409086, 2.777855, 4.457004 |
| 8.2.36 | 0.146450, 0.290486, 0.425488, 0.718924, 1.415539, 2.817287, 4.537255 | 0.146450, 0.145243, 0.141829, 0.143785, 0.141554, 0.140864, 0.141789 | 0.140075, 0.284380, 0.418819, 0.712144, 1.408910, 2.810698, 4.530379 |
| 8.3.6 | 0.146032, 0.284839, 0.427734, 0.700375, 1.422383, 2.810083, 4.497601 | 0.146032, 0.142419, 0.142578, 0.140075, 0.142238, 0.140504, 0.140550 | 0.139892, 0.278500, 0.421101, 0.693660, 1.415492, 2.803411, 4.490567 |
| 8.4.28 | 0.144320, 0.282642, 0.424223, 0.699623, 1.399364, 2.773815, 4.437887 | 0.144320, 0.141321, 0.141408, 0.139925, 0.139936, 0.138691, 0.138684 | 0.137926, 0.275688, 0.417020, 0.692606, 1.392520, 2.766972, 4.430870 |
| 8.5.13 | 0.146310, 0.289088, 0.428169, 0.705632, 1.396720, 2.808379, 4.500732 | 0.146310, 0.144544, 0.142723, 0.141126, 0.139672, 0.140419, 0.140648 | 0.139505, 0.281961, 0.420939, 0.698594, 1.389539, 2.801188, 4.493170 |

| PHP | Warm repeated total seconds (2 batches) | Warm average seconds/key |
|---|---|---|
| 8.0.30 | 0.285582, 0.574433, 0.861966, 1.434589, 2.869461, 5.767234, 9.208530 | 0.142791, 0.143608, 0.143661, 0.143459, 0.143473, 0.144181, 0.143883 |
| 8.1.34 | 0.281980, 0.558530, 0.852221, 1.422141, 2.822950, 5.673106, 9.052918 | 0.140990, 0.139632, 0.142037, 0.142214, 0.141147, 0.141828, 0.141452 |
| 8.2.36 | 0.285548, 0.564434, 0.846762, 1.415169, 2.803479, 5.630360, 9.006849 | 0.142774, 0.141108, 0.141127, 0.141517, 0.140174, 0.140759, 0.140732 |
| 8.3.6 | 0.292861, 0.575143, 0.872728, 1.486410, 2.897426, 5.761054, 9.327444 | 0.146431, 0.143786, 0.145455, 0.148641, 0.144871, 0.144026, 0.145741 |
| 8.4.28 | 0.280196, 0.550235, 0.828529, 1.374583, 2.761594, 5.501815, 8.850605 | 0.140098, 0.137559, 0.138088, 0.137458, 0.138080, 0.137545, 0.138291 |
| 8.5.13 | 0.278748, 0.560315, 0.868011, 1.404386, 2.793646, 5.657723, 9.029689 | 0.139374, 0.140079, 0.144668, 0.140439, 0.139682, 0.141443, 0.141089 |

These are CLI results only. The previous five-round validator benchmark
measured approximately 0.139-0.142 seconds per key and 4.45-4.54 seconds for
32 keys per pass. The expanded measurements supersede that smaller benchmark
for cold/repeated and 2-/3-entry comparisons.

## Current GitHub Actions benchmark

The current Custom Ed25519 workflow run
[`47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856)
tested source commit `66bf7e710bde4b38343425170e6c4425cd767e73`. Each job ran
the validator benchmark five rounds on Linux x86_64 CLI with
`PHP_INT_SIZE=8`; the exact per-version artifacts are linked in
`CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md`.

| PHP | Average seconds/key for 32 entries | Average seconds per 32-entry pass | Peak PHP memory |
|---|---:|---:|---:|
| 8.0.30 | 0.206030 | 6.593 | 2,097,152 bytes |
| 8.1.34 | 0.164448 | 5.262 | 2,097,152 bytes |
| 8.2.36 | 0.271582 | 8.691 | 2,097,152 bytes |
| 8.3.37 | 0.203406 | 6.509 | 2,097,152 bytes |
| 8.4.28 | 0.161193 | 5.158 | 2,097,152 bytes |
| 8.5.13 | 0.352744 | 11.288 | 2,097,152 bytes |

These are observed CI CLI measurements, not FPM/Apache or request-path
results. The runner-to-runner variation is substantial, and the 32-entry
pass range is slower than the earlier local expanded benchmark. Neither data
set is an approved performance budget. Runtime integration remains blocked
on a maintainer-approved performance position and actual deployment-SAPI
measurements; no caching or arithmetic optimization is implemented.

## Source-derived work per accepted public key

Counts below are static logical operation counts from the checked source,
not runtime instrumentation. Squares are classified as squares rather than
counted again as their internal multiply implementation. Decoder-dependent
root/sign corrections are represented as ranges.

| Work | Count |
|---|---:|
| Scalar bits processed for exact L | 253 |
| Point doublings | 253 |
| Conditional point additions (`popcount(L)`) | 73 |
| Complete point-addition formula invocations | 326 |
| Field additions in subgroup multiplication | 1,304 |
| Field subtractions in subgroup multiplication | 1,304 |
| Field multiplications in subgroup multiplication | 3,586 |
| Total logical field additions, including decode | 1,306 |
| Total logical field subtractions, including decode | 1,306-1,308 |
| Total logical field multiplications, including decode and affine setup | 3,848-3,850 |
| Total logical field squares, including decode | 266-267 |
| Field exponentiation calls | 1 |
| Operations in that exponentiation | 256 squares and 251 multiplications |
| Total logical field operations, including decode | 6,727-6,732 |

Each complete point-addition formula uses 4 field adds, 4 field subtracts,
and 11 field multiplies. Decode uses fixed-size inputs. The exponent is a
constant; reduction folds/corrections and scalar iteration limits are
independent of attacker-controlled input length after the exact 32-byte
check.

## Cost in a Trust Ring request

There is no Runtime or Trust Ring integration, so no actual WordPress
request-path measurement exists. A cold 32-key CLI batch measured
4.438-4.537 seconds; repeated two-batch samples imply 4.425-4.664 seconds
per batch. These timings are before WordPress bootstrap,
database/configuration reads, signature verification, or other request work.
Multiplying a measured per-key mean by ring size is a **projection**, not an
observed website request time. Even one key costs roughly a tenth of a second
in these local CLI runs. This is a material latency risk; no approved
performance budget exists.

## Architecture options reviewed (not implemented)

1. **Optimize field arithmetic.** Profile operations and consider an
   independently reviewed fixed-width representation or proven addition
   chain. Preserve canonical decoding, exact subgroup validation, and all
   existing differential/property tests. Do not optimize the corrected
   subtraction before the compatibility/review snapshot is frozen.
2. **Remove duplicate work.** Production point arithmetic stays projective
   after one affine decode; the oracle trace's affine conversions are test
   instrumentation, not production cost. The decoder does repeat some
   intermediate square work that could be shared, but any factoring changes
   arithmetic and must be reviewed against every vector and the independent
   oracle. No such change is proposed here.
3. **Validate once at a trusted release/install boundary.** This could avoid
   repeating expensive checks only if trust-ring bytes are authenticated and
   immutable at that boundary, and any change/rotation forces fresh
   validation. The Runtime has no such integration or established boundary.
4. **Request-local cache.** A request-local cache could help duplicate
   validations within one request, but not a single pass over unique keys.
   A future design must bind the exact raw key bytes, trust-ring digest,
   validator version, and Runtime version; it must define request snapshot
   semantics and invalidate on ring changes. No cache was added.
5. **Persistent cache.** Not recommended without a separate security design.
   Any future cache would have to bind exact raw public-key bytes, the
   trust-ring digest, validator version, and Runtime version; invalidate on
   ring changes, key rotation, and either code update; authenticate or
   recompute cache data; treat cache contents as untrusted; and define how
   previously cached invalid inputs are handled. It must never bypass
   exact-byte validation. No persistent cache was added.

## Resource and error behavior

Public input is rejected unless exactly 32 bytes before point decoding.
Subgroup multiplication has exactly 253 loop iterations; the scalar is the
fixed public constant L. Field multiplication loops over bounded 32-byte
operands, raw allocation is at most 64 coefficient slots, reduction has at
most eight folds and four final corrections, and exponentiation processes a
fixed 64 hex nibbles. No input-controlled scalar length, exponent length,
loop bound, or persistent allocation exists. The public validator catches
`Throwable` and fails closed; the independent reviewer must assess whether
this masks invariant faults. Existing deterministic 1,000-input no-throw
tests are finite regression probes, not coverage-guided fuzzing.

## Gates

- Obtain a maintainer-approved performance budget before any Runtime
  integration.
- Run the same measurements through actual supported PHP-FPM/Apache and
  WordPress request paths; these have not been tested.
- Keep performance work separate from the independent cryptographic review.
- Do not weaken subgroup checks, reduce scalar work, or add caching to make a
  benchmark pass.
