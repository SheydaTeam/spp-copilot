# Phase 7 --- Security Hardening, Performance, Compatibility & Release

## Role

Perform production hardening of Sheyda PHP Protector. Validate the
complete system against its threat model, compatibility commitments,
performance goals, and release criteria.

Do not introduce major architecture changes silently. Any change to
package format, opcode semantics, crypto, or trust boundaries requires
an ADR.

## 1. Mandatory review

Read all specifications, ADRs, implementation status, test reports,
known issues, and release workflow.

Inspect the full codebase, not only recently modified files.

Confirm the product build and end-to-end WordPress PoC work before
hardening.

## 2. Security review

Review: - source file discovery and path handling; - compiler parser and
AST validation; - IR validation; - bytecode generation; - instruction
verifier; - SPB reader and bounds checking; - canonical serialization; -
digest and signature verification; - public-key management; - runtime
loading; - VM dispatch and resource limits; - native import
resolution; - callback wrappers; - diagnostics and logs; - build
artifacts and release process.

Threat model must assume the customer administrator can inspect and
modify local files and runtime code.

Do not claim local runtime integrity checks make the system
tamper-proof.

## 3. Adversarial testing

Create test corpus for: - truncated packages; - oversized fields; -
integer overflow; - overlapping sections; - invalid offsets; - invalid
UTF-8; - unknown flags and mandatory sections; - invalid opcodes and
operands; - invalid constant/symbol indexes; - invalid branch targets; -
malformed exception tables; - invalid signatures and digests; - import
table abuse; - path traversal; - symlink edge cases; - resource
exhaustion; - recursion and stack exhaustion; - callback identity
manipulation; - malformed configuration.

Fuzz parser, package reader, bytecode verifier, and any binary decoding
boundaries.

All fuzz failures must be triaged and converted to regression tests
where applicable.

## 4. Cryptographic review

Verify: - no custom cryptographic algorithm exists; - the native PHP Sodium
extension and libsodium >=1.0.18 are available in the actual PHP 8.0--8.5
Runtime SAPI; - only `sodium_crypto_sign_verify_detached()` performs
signature verification; - the ADR-004 native key-validation path rejects all
strict-validation negative vectors; - signature verification cannot be
bypassed by normal malformed input; - private signing keys are
absent from source and customer artifacts; - key IDs and rotation
behavior are documented; - canonical signing bytes are stable; - failure
is closed, not silently downgraded.

Encryption must remain disabled unless the approved key-management ADR
supports it. If enabled, conduct a separate review of nonce uniqueness,
authentication, key wrapping, rotation, and extraction risk.

## 5. PHP compatibility

Run all relevant suites on: - PHP 8.0 - PHP 8.1 - PHP 8.2 - PHP 8.3 -
PHP 8.4 - PHP 8.5

Verify: - runtime source parses on PHP 8.0; - no accidental use of
later-only syntax/API; - behavior of supported language constructs is
consistent; - WordPress bridge tests pass; - generated product installs
and runs on every declared version.

If any version fails, do not advertise support for the full range.
Report exact failures and propose a fix or narrowed compatibility range.

## 6. Performance review

Benchmark: - compiler throughput; - package build time; - package load
and signature verification; - cold and warm VM execution; - memory
consumption; - opcode dispatch overhead; - native bridge overhead; -
realistic WordPress request scenarios.

Compare with native PHP using representative fixtures, not only
microbenchmarks.

Identify bottlenecks and optimize only with regression tests. Report raw
measurements, environment, PHP version, and methodology.

## 7. Operational and release readiness

Verify: - deterministic error codes; - useful diagnostics without source
leakage; - safe failure behavior; - documented installation and update
process; - runtime compatibility metadata; - package format
versioning; - key rotation procedure; - build reproducibility where
practical; - release artifact inspection; - rollback strategy; - support
and troubleshooting documentation.

Confirm no SPP licensing or activation code has been introduced. راست‌چین
remains the external licensing authority.

## 8. Documentation

Create/update: - `docs/security/THREAT-MODEL.md` -
`docs/security/SECURITY-REVIEW.md` -
`docs/security/FUZZING-RESULTS.md` - `docs/performance/BENCHMARKS.md` -
`docs/release/RELEASE-CHECKLIST.md` - `docs/IMPLEMENTATION-STATUS.md`

Document residual risks honestly.

## 9. Release gate

A production release is permitted only when: 1. all critical/high
security findings are fixed or formally accepted; 2. package
verification and malformed-input tests pass; 3. all implemented features
have regression tests; 4. PHP 8.0--8.5 matrix passes; 5. WordPress PoC
and representative product integration pass; 6. performance is measured
and acceptable against agreed thresholds; 7. release keys and rotation
are handled securely; 8. documentation matches actual behavior; 9. no
plaintext protected source is accidentally shipped; 10. no license
subsystem exists inside SPP.

If any gate is unmet, mark release as blocked. Do not hide failures or
claim production readiness.

## 10. Final report

Provide: - security findings and severity; - fixed and accepted risks; -
fuzzing summary; - PHP compatibility results; - WordPress integration
results; - performance measurements; - release artifact audit; -
outstanding issues; - release decision: READY or BLOCKED.

Stop after Phase 7.
