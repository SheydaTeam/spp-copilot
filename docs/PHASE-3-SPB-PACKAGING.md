# Phase 3 --- SPB Container, Package Validation & Digital Signatures

## Role

Implement the SPB binary package container, package builder, package
reader, structural validator, integrity digests, and digital signature
workflow.

This phase creates trustworthy package artifacts. Do not implement the
VM execution loop.

## 1. Mandatory review

Read the SPB specification and all relevant ADRs, Phase 2 bytecode
implementation, tests, and implementation status. Confirm bytecode
generation and verification are stable.

If binary layout, canonical serialization, signature coverage, or key
rotation remains unresolved, stop and request an approved ADR.

## 2. Fixed security requirements

-   SHA-256 section digests.
-   Ed25519 package signatures.
-   Private signing keys only in controlled release/build
    infrastructure.
-   Public verification keys distributed with trusted runtime
    configuration.
-   No custom cryptography.
-   Runtime signature verification uses native PHP Sodium only. The extension
    must be loaded in the actual customer SAPI; no PHP-level or alternate
    verification backend is permitted.
-   Supported customer PHP versions are 8.0–8.5 on 64-bit PHP only.
    `PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.
-   The future Runtime must check `PHP_INT_SIZE === 8` in the actual execution
    SAPI before loading an SPB package, validating a trust ring or custom
    Ed25519 public key, verifying a detached signature, or executing protected
    bytecode. This documentation does not authorize implementation now.
-   No license data or license workflow in SPB.
-   Signature is package integrity/authenticity, not authorization or
    licensing.
-   Encryption remains disabled unless an approved key-management ADR
    explicitly enables it.
-   Never embed a universal decryption secret in distributed runtime.

## 3. Implement

-   fixed-width SPB header according to approved binary layout;
-   section directory and section type registry;
-   canonical serialization;
-   package metadata and compatibility manifest;
-   section digest generation;
-   signing interface and release signer;
-   runtime-side signature verifier interface;
-   key ID and public-key selection;
-   package builder;
-   package reader;
-   structural validator;
-   package inspection CLI;
-   deterministic package tests.

Keep format encoding independent from filesystem operations.

## 4. Package validation

Validate before trusting or allocating from package data: - magic and
format version; - header length and flags; - section count and bounds; -
integer overflow; - offsets and lengths; - overlapping sections
according to format rules; - required and unknown section types; - UTF-8
fields where required; - product/package identifiers; - PHP and runtime
compatibility range; - digest values; - signature; - symbol and bytecode
structure delegated to the bytecode verifier.

Reject malformed input with stable error codes. Never partially execute
or expose a partially validated package.

## 5. Signing workflow

Define a clear release process: 1. Build bytecode and sections. 2.
Serialize canonical header and directory. 3. Hash stored sections. 4.
Construct canonical signing message. 5. Sign with Ed25519 private key.
6. Write signature envelope. 7. Re-open package and verify it
independently. 8. Publish only if verification succeeds.

Private keys must not be committed, logged, copied into customer
package, or exposed through CLI arguments/process listings. Prefer
protected CI secrets or a dedicated signing service. Document key
rotation and compromise response.

## 6. Encryption decision

Do not enable encryption merely because the package is binary. Local
runtime must access executable content, so a key available on customer
hosting can be extracted by a sufficiently capable administrator.

Unless the approved ADR proves a defensible key provisioning design,
ship signed unencrypted bytecode. Document this as an intentional
security decision, not an unfinished feature hidden from users.

## 7. Tests

Add: - binary golden fixtures; - endian and integer boundary tests; -
truncated header/section tests; - oversized length and overflow tests; -
overlapping section tests; - unknown mandatory/optional section tests; -
invalid flags/version tests; - digest mismatch tests; - invalid
signature tests; - wrong key ID tests; - key rotation tests; - tampering
tests for every signed field; - deterministic package build tests; -
fuzz tests for reader and validator.

Test on 64-bit PHP 8.0--8.5 for runtime-side package reading, Native Sodium
preflight and verification, and ADR-004 strict public-key validation.

## 8. Documentation

Create/update: - `docs/package/SPB-FORMAT.md` -
`docs/package/SIGNING-WORKFLOW.md` - `docs/package/KEY-MANAGEMENT.md` -
`docs/package/VALIDATION-ERRORS.md` - `docs/IMPLEMENTATION-STATUS.md`

## 9. Acceptance criteria

Phase 3 is complete only when: 1. package format matches approved binary
specification; 2. package builder and reader interoperate; 3. signature
verification is mandatory and succeeds for valid packages; 4. any
signed-content tampering is rejected; 5. malformed and hostile packages
are safely rejected; 6. private signing keys never ship; 7. 64-bit PHP
8.0--8.5 tests pass (`PHP_INT_SIZE === 8`); 8. encryption is either
explicitly disabled or implemented
only under approved ADR; 9. no license mechanism is present.

Stop after Phase 3. Do not start VM execution until package validation
is independently tested.
