# Custom Ed25519 Validator — Architecture Decisions

**Status:** Maintainer decision required; no architecture option is approved.

This memo records the PHP integer-width decision required before the custom
validator can be considered compatible with every project-supported host. It
does not change the validator, Runtime requirements, or either ADR.

## Current evidence

- Project documents (`TRD.md`, `RUNTIME-SPEC.md`, and ADR-009) declare PHP
  8.0-8.5 but do not declare 32-bit or 64-bit PHP support.
- `Ed25519PublicKeyValidator::validate()` returns `false` unless
  `PHP_INT_SIZE === 8`.
- Field arithmetic uses byte strings and base-256 coefficients. The largest
  schoolbook coefficient is `32 * 255^2 = 2,080,800`; source-bound analysis
  puts carry, byte sums, and shifts well below signed 32-bit limits.
- No 32-bit PHP runtime has been tested. Source bounds are not a runtime
  compatibility result.
- Local PHP 8.0.30-8.5.13 evidence is Linux x86_64 CLI with
  `PHP_INT_SIZE=8`. The remote workflow file is not present on GitHub `main`;
  dispatch returned HTTP 404. No remote compatibility result exists.

## Option A — explicitly require 64-bit PHP

Retain the existing architecture guard and make the requirement explicit in
the product contract.

Required follow-up after maintainer approval:

- Update TRD, RUNTIME-SPEC, deployment and compatibility documentation, and
  ADR-009 to state `PHP_INT_SIZE === 8`.
- Add a deployment diagnostic before protected execution. Reserve its
  identifier through the normal diagnostics process; this memo does not
  assign a product diagnostic code.
- Add PHP 8.0-8.5 tests proving the architecture check fails closed and the
  diagnostic is actionable in the actual deployment SAPI.
- Ask Release Engineering to identify affected hosting and deployment
  environments before publishing the restriction.

Impact: any otherwise supported PHP 8.0-8.5 environment using a 32-bit PHP
build would become unsupported for this product path. The current record does
not identify how many deployments this affects; hosting inventory is needed.

## Option B — preserve 32-bit PHP support

Retain the existing PHP 8.0-8.5 version range and make the validator run on
32-bit builds.

Source inspection has not found an arithmetic expression requiring signed
64-bit values. The principal work is therefore a compatibility investigation,
not an assumed limb redesign:

- Audit every integer expression, bit shift, `intdiv`, array index, carry,
  allocation bound, and PHP string/array conversion under 32-bit semantics.
- Remove or revise the `PHP_INT_SIZE` rejection only after that audit and
  independent review.
- Execute the full field, point, validator, differential-oracle, fuzz/property,
  and resource suite on an actual 32-bit PHP 8.0-8.5 environment for every
  version the project claims to support.
- Add those architectures to CI and publish the precise OS, CPU architecture,
  PHP build, SAPI, and `PHP_INT_SIZE` results.

The existing byte-bound calculations make 32-bit support plausible; they do
not prove it. If a complete 32-bit matrix cannot be provisioned, this option
remains unverified and must not be claimed.

## Recommendation (not a decision)

Option A is the lower immediate compatibility risk because it preserves the
current code guard. It would explicitly narrow the hosting contract and
requires maintainer approval after Release Engineering assesses customer
impact. Option B may preserve broader hosting compatibility, but must wait
for real 32-bit PHP execution and independent arithmetic review. Neither
option is selected here.

## Decision record

- Maintainer choice: **UNRESOLVED**
- Approval date: **NOT RECORDED**
- Release Engineering impact assessment: **NOT COMPLETED**
- Validator guard changed: **NO**
- Runtime/Trust Ring integration authorized: **NO**

## Source identity and limitations

The inspected Git commit is
`9dc733cc3540bff7b51fe7468dcf078f2ab4fd19` (`main`). The worktree is dirty:
the validator, fixtures, tests, workflows, and supporting evidence are not
represented by that commit. The previous review manifest is
`CUSTOM-ED25519-INDEPENDENT-REVIEW-SHA256SUMS`, with SHA-256
`664cca930b864602cedff57535714377d47b91f6c2b76785ecbc08b52012ea3b`; it
identifies selected source and test files, not a Git commit or a complete
design-document snapshot. See the independent review package for the exact
manifest scope and remote CI limitation.
