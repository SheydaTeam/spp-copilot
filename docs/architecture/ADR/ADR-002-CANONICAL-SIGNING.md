# ADR-002: Canonical Package Signing

- **Status:** Proposed
- **Decision:** Pending approval

## Context

SPB authenticity and integrity require a canonical representation that cannot
vary between build and verification implementations.

## Problem

The repository contains no signing specification or canonical serialization
rules.

## Options

1. Sign raw canonical package bytes excluding the signature section.
2. Sign a manifest containing package metadata and section digests.
3. Sign every section plus the complete package hash.

## Recommendation

Define a canonical manifest containing format version, Runtime compatibility,
section identities, exact lengths, and SHA-256 digests. Sign this manifest with
Ed25519, and verify the package against the manifest before VM execution.
Specify encoding and length framing exactly.

## Consequences

Canonicalization is implementation-visible and must be frozen before build and
runtime code are written.

## Security implications

Ambiguous encodings, alternate base encodings, and signatures over mutable
metadata are forbidden.

## Performance implications

Verification requires one digest pass plus Ed25519 verification.

## Compatibility implications

The exact canonical encoding must be host-independent and usable by PHP 8.0.
