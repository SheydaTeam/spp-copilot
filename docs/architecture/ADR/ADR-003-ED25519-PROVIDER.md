# ADR-003: Ed25519 Provider and PHP 8.0 Compatibility

- **Status:** Proposed
- **Decision:** Pending approval

## Context

The runtime may run on hosting without Composer or proprietary extensions.
Ed25519 support must work under PHP 8.0 through 8.5 or be based on a verifiable
pure-PHP implementation.

## Problem

No provider policy is available and OpenSSL Ed25519 support varies by PHP
build.

## Options

1. Require OpenSSL Ed25519.
2. Implement Ed25519 and SHA-512 in pure PHP.
3. Use sodium when available with an allowed pure-PHP fallback.

## Recommendation

Require a pure-PHP verification implementation or a tested, deterministic
fallback with no external package dependency. Do not require sodium or custom
extensions. Final provider selection must include security review and
interoperability vectors.

## Consequences

Pure-PHP verification may have higher startup cost and needs constant-time
review and strict input validation.

## Security implications

Private signing keys remain outside runtime distributions. Verification
implementation must reject malformed encodings and malformed signatures.

## Performance implications

Package verification is allowed to use bounded cryptographic work; benchmark
both cold and warm requests.

## Compatibility implications

No provider may depend on features unavailable in PHP 8.0.
