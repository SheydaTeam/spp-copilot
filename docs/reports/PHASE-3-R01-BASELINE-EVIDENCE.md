# Phase 3 R-01 Remediation Baseline Evidence

**Baseline status:** Frozen

**Record date:** 2026-12-06

## Actual repository state

- **Initial Git HEAD:** `f66e4c0cc346965c2e26498ce690862ab90d61db`
- **Staged tracked changes:** None
- **Unstaged tracked-file changes:** None
- **Tracked-file diff SHA-256:** `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855`
- **Tracked Git-index aggregate SHA-256:** `4660f4b6552e9b4842a985b6f4d90d4f515cde85f3f5e1fa4fa2e730d551a30d`
- **PHP at baseline:** `8.5.13`
- **PHP_INT_SIZE:** `8`
- **SAPI:** `cli`
- **Native Sodium:** Loaded

The historical HEAD and worktree description in earlier planning documents
does not replace this actual state.

## Staged and unstaged inventory

- Staged tracked paths: none.
- Unstaged tracked paths: none.
- Complete tracked-file diff: empty.

## Untracked-file inventory

```text
docs/reports/PHASE-3-FINAL-ACCEPTANCE-AUDIT.md
docs/reports/PHASE-3-REMEDIATION-PLAN.md
docs/specs/SPEC-SPB-CONTAINER.md
packages/compiler/bin/spp-package.php
packages/compiler/src/Spp/Package/CanonicalSigning.php
packages/compiler/src/Spp/Package/CompilerBuildManifest.php
packages/compiler/src/Spp/Package/DetachedSignatureVerifier.php
packages/compiler/src/Spp/Package/InvalidSpbException.php
packages/compiler/src/Spp/Package/NativeSodiumPreflightException.php
packages/compiler/src/Spp/Package/NativeSodiumPreflight.php
packages/compiler/src/Spp/Package/PackageInspector.php
packages/compiler/src/Spp/Package/PackageReader.php
packages/compiler/src/Spp/Package/PackageSignerInterface.php
packages/compiler/src/Spp/Package/SignEnvelope.php
packages/compiler/src/Spp/Package/SpbBuilder.php
packages/compiler/src/Spp/Package/SpbContainer.php
packages/compiler/src/Spp/Package/SpbMeta.php
packages/compiler/src/Spp/Package/SpbSection.php
packages/compiler/src/Spp/Package/SpbSectionNotFoundException.php
packages/compiler/tests/CanonicalSigningTest.php
packages/compiler/tests/SpbContainerTest.php
packages/compiler/tests/SpbMetaTest.php
packages/compiler/tests/SpbPackageApiTest.php
tasks/plan.md
tasks/todo.md
```

These are pre-existing remediation implementation, specification, report,
test, and task artifacts. They are preserved and are distinguished from
subsequent remediation changes.

## Relevant baseline SHA-256 values

```text
a2e5391f8f364c59f07283b4b81cae87094e037bd7a7df6f9a66a0aa9b69af00  docs/reports/PHASE-3-FINAL-ACCEPTANCE-AUDIT.md
e681caf1bce1043895909b071a9d765121d4e882721c30674c214da91d3de0af  docs/reports/PHASE-3-REMEDIATION-PLAN.md
b2b02b9602b35c763b9dee7427e0b78aabea2f185f388c7b5df4252b9c319cc9  docs/specs/SPEC-SPB-CONTAINER.md
3798d76cdca8592e72545f516bc8862f14cc83e4505598fcc91b492204f028c6  SpbContainer.php
0a86e8c1451ff7d1087c0d24a5e866d9b48cc8c31654daec47f0d10223def9f1  SpbMeta.php
6370f0a88e7e12df849d3d302e37092fc9204a83b7449a57d016756911a0c0bf  CompilerBuildManifest.php
106f2a4c0c62c2d84ddfa1882a7dc42d87c3070eca366d4fcc97980a5c30ce68  CanonicalSigning.php
7579a9a4ec1be7cfb836bf7f9495fbb5bce17b1161dedf58d43629346ed56795  SignEnvelope.php
1ff5cf5c9b59b4418a0cea7c9118a11c6e939b75fd579740c5c9472ef7037fdc  NativeSodiumPreflight.php
de9993c8b1bf1bd3dd0b73ef31acf053d3d39085f9b0be0b3a3e2021acf1de77  DetachedSignatureVerifier.php
```

The source-list values above are baseline observations. A complete remediation
source manifest may replace or extend this list once remediation files are
immutable.

## Baseline test status

- PHP: `8.5.13`
- `PHP_INT_SIZE`: `8`
- Native Sodium: loaded
- `composer test -- --do-not-cache-result`: 67 tests, 145 assertions
- `vendor/bin/phpunit --configuration tests/native-sodium/phpunit.xml --do-not-cache-result`:
  13 tests, 282 assertions, 1 skip
- `git diff --check`: no output

The Native-Sodium one-skip result is not Phase 3 acceptance evidence.

## R-01 acceptance

- Actual HEAD recorded: passed.
- Staged/unstaged inventory recorded: passed.
- Untracked inventory recorded: passed.
- Relevant reports/spec/source hashes recorded: passed.
- Pre-existing changes preserved: passed.
- Baseline reproducibility evidence recorded: passed.
