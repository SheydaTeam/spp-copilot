# Phase 3 R-01 Remediation Baseline

**Status:** `COMPLETE`

**Plan revision:** 1.3

**Baseline date:** 2026-12-06

## Immutable baseline

- **Initial HEAD:** `f66e4c0cc346965c2e26498ce690862ab90d61db`
- **PHP:** 8.5.13, CLI, NTS
- **Architecture:** 64-bit, `PHP_INT_SIZE=8`
- **Native Sodium:** loaded
- **Git branch:** `main`, tracking `origin/main`
- **Staged tracked changes:** none
- **Unstaged tracked changes:** none
- **Tracked-file diff:** empty

## Pre-existing untracked inventory

At initial R-01 capture, only `docs/reports/` was untracked. The report
directory contained:

- `docs/reports/PHASE-3-FINAL-ACCEPTANCE-AUDIT.md`
- `docs/reports/PHASE-3-REMEDIATION-PLAN.md`

Existing report and evidence files are preserved and are not remediation
changes unless explicitly modified for later tasks.

During the R-01 process, additional untracked paths appeared in the shared
worktree:

- `docs/proposals/`
- `docs/reports/PHASE-3-R08-R09-DECISION-PACKAGE.md`

These paths were not present in the initial R-01 inventory and are not
silently incorporated into remediation source changes.

R-01 evidence files are in `docs/reports/phase3-r01/`.

## Baseline test status

| Suite | Result |
|---|---|
| `composer test -- --do-not-cache-result` | PASS: 77 tests, 158 assertions |
| `vendor/bin/phpunit --configuration tests/phase3/phpunit.xml --do-not-cache-result` | PASS: 3 tests, 18 assertions |
| `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml --do-not-cache-result` | PASS: 13 tests, 282 assertions, 1 skipped |
| `vendor/bin/phpunit --configuration tests/custom-ed25519/phpunit.xml --do-not-cache-result` | PASS: 12 tests, 1148 assertions |
| `git diff --check` | PASS |

The Native-Sodium absence KAT remains skipped because this PHP build loads
Native Sodium.

## Evidence manifest

The R-01 directory contains the initial branch/status output, staged and
unstaged empty diffs, complete untracked inventory, complete tracked-file
SHA-256 manifest, and baseline suite outputs.
