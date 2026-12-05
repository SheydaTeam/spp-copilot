# Implementation Plan: Phase 3 SPB Packaging

## Overview

Implement the five approved Phase 3 modules in dependency order:
`spb-container`, `meta-schema`, `canonical-signing`, `package-api`, and
`package-verification`. The result is a bounded pure-PHP package format and
native-Sodium verification boundary. It does not integrate Runtime trust,
the custom public-key validator, VM execution, or encryption.

## Architecture Decisions

- All implementations use PHP 8.0-compatible syntax and reject non-8
  `PHP_INT_SIZE` at package-processing boundaries.
- The container module owns fixed layout and structural safety only.
- META parsing owns ADR-014 payload validation only.
- Canonical signing owns the ADR-002 transcript and SIGN envelope but exposes
  private signing operations only through an explicit signer interface.
- Package API owns Builder/Reader/CLI and never produces a trusted package.
- Package verification owns native-Sodium preflight and detached signature
  verification only; it never establishes key trust.

## Task List

### Phase 1: Container Foundation

1. Add container data/value classes and diagnostic exception.
2. Implement architecture guard and overflow-safe header/directory parsing.
3. Implement canonical recognized/unknown ordering and minimal padding.
4. Add container golden fixtures and malformed-input tests.

### Phase 2: META Schema

5. Implement accepted ADR-014 META header/TLV validation.
6. Implement CBM and deterministic compiler-build-ID support.
7. Add META 148-byte golden fixture and negative fixtures.

### Phase 3: Canonical Signing

8. Implement byte-exact ADR-002 transcript construction.
9. Implement exact 82-byte SIGN envelope and signer interface.
10. Add transcript, envelope, and tampering golden tests.

### Phase 4: Package API

11. Implement package Builder for canonical containers and sections.
12. Implement bounded Reader and absent-section semantics.
13. Add inspection CLI and package API contract tests.

### Phase 5: Native Verification

14. Implement native-Sodium preflight and detached signature verification.
15. Add PHP 8.0-8.5/64-bit and native-extension negative tests.
16. Document and verify the boundary never creates a trusted package.

### Checkpoints

- Container: structural tests pass; no payload or crypto code is present.
- META: golden fixture digests and TLV rejection tests pass.
- Signing: transcript and envelope bytes match ADR-002.
- Package API: builder/reader/CLI interoperate on golden bytes.
- Verification: native-Sodium tests pass; no trust state or Runtime integration
  exists.
- Final: full suite, 64-bit architecture checks, and `git diff --check` pass.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Integer truncation or wraparound | Unsafe parsing | Bound u64 high bytes before conversion; 64-bit guard |
| Noncanonical padding/order | Multiple encodings | Exact minimal placement and unknown-section sort rules |
| Private-key leakage | Security risk | Ephemeral test keys only; signer interface for external signing |
| Trust confusion | Authentication bypass | Verification returns signature result only, never trusted package |
| Scope creep | VM/custom crypto integration | Enforce module boundaries and stop conditions |

## Verification

- `composer test -- --do-not-cache-result`
- `vendor/bin/phpunit --configuration tests/phase3/phpunit.xml --do-not-cache-result`
- Package-specific PHPUnit configuration after it is introduced
- `git diff --check`
