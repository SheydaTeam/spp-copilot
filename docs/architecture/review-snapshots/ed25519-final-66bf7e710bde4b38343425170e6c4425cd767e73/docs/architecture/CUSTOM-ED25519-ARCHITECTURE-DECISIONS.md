# Custom Ed25519 Validator — Architecture Decisions

**Status:** Maintainer-approved product compatibility policy
**Decision date:** 2026-12-05

## Decision: 64-bit PHP is mandatory

The maintainer has approved this architecture decision for the custom
cryptographic component:

- Supported PHP versions remain PHP 8.0–8.5.
- `PHP_INT_SIZE MUST equal 8.`
- 32-bit PHP environments are unsupported.
- This policy applies wherever the compiler's custom cryptographic component
  executes and to every future customer Runtime that includes it.
- No 32-bit compatibility implementation is planned.
- Supporting 32-bit PHP in the future requires a new maintainer-approved
  architecture decision, an independent arithmetic design, and a complete
  security and compatibility review.

This is a product compatibility policy, not a temporary implementation
limitation. Source-level arithmetic bounds that may fit in signed 32-bit
integers do not override this decision or establish 32-bit product support.

## Future change requirements

Any proposal to support 32-bit PHP must first receive a new maintainer-approved
architecture decision. It must include an independent arithmetic design and
complete security and compatibility review, including execution on every
claimed PHP version and SAPI. Until then, no fallback or 32-bit compatibility
implementation is permitted.

## Existing implementation and evidence

`Ed25519PublicKeyValidator::validate()` already rejects execution unless
`PHP_INT_SIZE === 8`. The field and point arithmetic APIs must enforce the
same condition before performing cryptographic operations. The isolated
validator remains unintegrated into Runtime or trust rings.

The current Custom Ed25519 Actions run
[`47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856)
passed all six PHP 8.0–8.5 jobs at source commit
`66bf7e710bde4b38343425170e6c4425cd767e73`. The jobs ran on Linux x86_64 CLI,
recorded `PHP_INT_SIZE=8`, and passed the custom suite and independent oracle.
The CI artifacts and benchmark results are catalogued in
`CUSTOM-ED25519-FINAL-INDEPENDENT-REVIEW-PACKAGE.md`. These results do not
establish PHP-FPM, Apache request execution, or WordPress interoperability;
those remain unverified SAPI gates. No 32-bit runtime is supported or
required for testing.

The arithmetic implementation uses byte-oriented values and bounded integer
coefficients. That implementation detail does not imply a supported 32-bit
environment. No field arithmetic or point arithmetic redesign is authorized
by this decision.

## Decision record

- Maintainer choice: **64-bit PHP only**
- Decision date: **2026-12-05**
- `PHP_INT_SIZE`: **MUST equal 8**
- PHP 32-bit: **unsupported**
- 32-bit compatibility implementation planned: **no**
- Runtime/Trust Ring integration authorized: **no**
- Encryption: **disabled**

The 64-bit policy does not approve ADR-003 or ADR-004, close the independent
security-review requirement, authorize Runtime preflight implementation, or
authorize Phase 3.
