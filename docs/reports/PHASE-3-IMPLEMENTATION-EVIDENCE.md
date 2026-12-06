# Phase 3 Remediation Implementation Evidence

**Plan revision:** 1.3

**Git HEAD:** `f66e4c0cc346965c2e26498ce690862ab90d61db`

**Tracked worktree source manifest aggregate:** `573ce7797c3a771337d6ab44524aa7bacc36dc9cee531ec9c1116f9802cfe370`

## Task status

| Task | Status | Evidence |
|---|---|---|
| R-01 | COMPLETE | `docs/reports/PHASE-3-R01-BASELINE.md` |
| R-02 | COMPLETE | Existing parser plus 64-bit/high-u64 and 33-entry tests |
| R-03 | COMPLETE | Duplicate and unknown-TLV handling; required-feature count fixed |
| R-04 | COMPLETE | 206-byte CBM fixture; build ID now returns exactly 16 raw bytes |
| R-05 | COMPLETE | Native-Sodium origin/constants checks plus RFC 8032 positive, signature-negative, and message-negative checks |
| R-06 | COMPLETE | Ephemeral-key package build/verify and wrong-key-ID/transcript tests |
| R-07 | COMPLETE | Structural padding and signature-tampering suite; container boundary mutations |
| R-08 | BLOCKED | Optional/default call arity and approved static resource limits remain unresolved; serialized top-level-unit format is unresolved |
| R-09 | BLOCKED | R-08 and approved serialized CODE format are unresolved |
| R-10 | COMPLETE | Inspector/reader/verifier expose no publisher-trust state |
| R-11 | BLOCKED | Only PHP 8.5.13 CLI evidence is available; PHP 8.0-8.4 and web SAPIs are unavailable |
| R-12 | BLOCKED | R-11 did not pass, so final matrix/acceptance criteria cannot be established |

## Implementation changes

- `packages/compiler/src/Spp/Package/SpbMeta.php`
  - Every TLV tag now participates in strict ordering and duplicate rejection.
  - Unknown non-critical fields remain permitted for the schema major.
  - Required-feature count is enforced as zero until the registry assigns IDs.
- `packages/compiler/src/Spp/Package/CompilerBuildManifest.php`
  - `buildId()` now returns exactly 16 raw bytes derived from the first 16
    bytes of the domain-separated digest.
- `packages/compiler/src/Spp/Package/NativeSodiumPreflight.php`
  - RFC 8032 self-test now checks valid signature, modified signature, and
    modified message rejection.
- `packages/compiler/tests/SpbMetaTest.php`
  - Golden build-ID test verifies raw 16-byte output through hexadecimal
    representation.
- `packages/compiler/tests/SpbContainerTest.php`
  - Added high-u64 offset and 33-entry boundary coverage.

## Focused test evidence

| Command | Result |
|---|---|
| `composer test -- --do-not-cache-result` | PASS: 79 tests, 160 assertions |
| `vendor/bin/phpunit --configuration tests/phase3/phpunit.xml --do-not-cache-result` | PASS: 3 tests, 18 assertions |
| `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml --do-not-cache-result` | 13 tests, 282 assertions, 1 skipped: Sodium absence skipped because local Sodium is loaded |
| `git diff --check` | PASS |

## PHP compatibility

| PHP | Result |
|---|---|
| 8.0 | NOT RUN |
| 8.1 | NOT RUN |
| 8.2 | NOT RUN |
| 8.3 | NOT RUN |
| 8.4 | NOT RUN |
| 8.5.13 64-bit CLI | RUN: PASS focused suites; `PHP_INT_SIZE=8`, Native Sodium loaded |

Web SAPI evidence: `NOT RUN`.

## Specification conflicts

R-08/R-09 remain stopped because the repository lacks approved:

- Serialized CODE payload format.
- Approved serialized Top-Level Unit representation.
- Approved static resource limits.
- Resolved default/optional parameter call-arity semantics.
- Approved serialized cross-section formats for CONS/SYMB/FUNC/CLAS/EXCP/IMPT/SMAP.

The existing serialized-CODE proposal is explicitly draft and is not treated
as normative.

No accepted ADR was modified. `CONS` remains the canonical 4-byte identifier,
and 64-byte/32-byte/82-byte widths are unchanged.
