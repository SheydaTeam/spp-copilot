# Phase 3 R-12 Final Regression Evidence

**Evidence date:** 2026-12-06

**Final source HEAD:** `f66e4c0cc346965c2e26498ce690862ab90d61db`

**Working-tree state:** Remediation changes are staged neither as a commit nor
staged Git changes; R-12 evidence is for the actual dirty working tree.

**Tracked diff SHA-256:** `9962018d3b58bc11b409d5f1aba4861a39801fe0ad0b2629ce004a5ba96394ce`

**Relevant source/test/workflow aggregate SHA-256:** `de3b33a0eb103bf05c927e13821c2a7689030a05bff6d488e12feb4a35eedd75`

## Task status

| Task | Status | Evidence |
|---|---|---|
| R-01 | Passed | Baseline report exists at `docs/reports/PHASE-3-R01-BASELINE-EVIDENCE.md` |
| R-02 | Passed | Container suite tests canonical bounds, padding, ordering and 64-bit/u64 rejection |
| R-03 | Passed | Unknown TLV duplicate test reproduces and rejects the defect |
| R-04 | Passed | 206-byte CBM fixture and invalid source-revision test pass |
| R-05 | Passed locally | Native-Sodium RFC KAT runs in preflight test path |
| R-06 | Passed locally | Ephemeral signed-package verify/reject test passes |
| R-07 | Passed locally | Structural padding and detached-signature tampering use separate layers |
| R-08 | Blocked | HALT fixed-arity/call checks pass, but resource-limit values and top-level-unit serialized test surface remain unspecified |
| R-09 | Blocked | No approved serialized CODE section format or serializer exists; no signed malformed-CODE test can be constructed without a format decision |
| R-10 | Passed locally | Inspector/Reader/verifier tests preserve untrusted-only and signature-validity-only boundaries |
| R-11 | Blocked | Only PHP 8.5.13 CLI was run locally; PHP 8.0-8.5 workflow matrix was not executed |
| R-12 | Complete evidence capture, final audit blocked | Full local suites ran; unresolved R-08/R-09/R-11 prevent approval |

## Local test results

| Command | Result |
|---|---|
| `php -r 'printf("PHP=%s PHP_INT_SIZE=%d SAPI=%s Sodium=%s\n", PHP_VERSION, PHP_INT_SIZE, PHP_SAPI, extension_loaded("sodium") ? "yes" : "no");'` | PHP 8.5.13, PHP_INT_SIZE=8, SAPI=cli, Sodium loaded |
| `composer test -- --do-not-cache-result` | 77 tests, 158 assertions, passed |
| `vendor/bin/phpunit --configuration tests/phase3/phpunit.xml --do-not-cache-result` | 3 tests, 18 assertions, passed |
| `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml --do-not-cache-result` | 13 tests, 282 assertions, 1 no-Sodium subprocess skip |
| Package and PHP lint command | All package and test PHP files lint clean |
| `git diff --check` | Passed |

No PHP 8.0, 8.1, 8.2, 8.3, or 8.4 local row or remote matrix result is
available for the remediation revision.

## Unresolved acceptance evidence

1. R-08 resource limits have no approved numeric thresholds or serialization
   contract. HALT and fixed-arity behavior were corrected, but a complete
   opcode/resource acceptance matrix is not available.
2. R-09 has no accepted serialized CODE section format or compiler serializer.
   The exact signed-package malformed-CODE test cannot be implemented safely.
3. R-11 remote PHP matrix evidence is absent. The Native-Sodium suite's
   no-Sodium subprocess row is skipped on builds that load Sodium under
   `php -n`; it is not an executed absence result.
4. No web-SAPI/FPM/Apache/WordPress result is available.

## Security boundaries

- No custom Ed25519 signature verifier or sodium compatibility fallback was
  added.
- No customer Runtime, Trust Ring, custom public-key validator, encryption,
  license mechanism, or VM instruction execution was added.
- Package signature validity remains separate from public-key trust and
  publisher authentication.
