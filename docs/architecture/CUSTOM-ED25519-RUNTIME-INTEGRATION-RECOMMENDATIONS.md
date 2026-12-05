# Custom Ed25519 Runtime Integration Recommendations

**Status:** Recommendations only; unimplemented and not authorized for
Runtime or Trust Ring integration.

## Evidence and performance context

The current custom-validator Actions run
[`47519589856`](https://github.com/SheydaTeam/spp-copilot/actions/runs/47519589856)
passed the PHP 8.0–8.5 CLI matrix at commit
`66bf7e710bde4b38343425170e6c4425cd767e73`. The 32-entry benchmarks ranged
from 0.161 to 0.353 seconds per key, or 5.158 to 11.288 seconds per
32-entry pass, with 2 MiB peak PHP memory. Earlier local cold/repeated
measurements were about 4.425–4.664 seconds per 32-entry batch. Neither set
is a WordPress request measurement or an approved performance budget.

## Proposed validation boundary

If a future Runtime design is separately authorized, validate every trust
ring key at a trusted installation/update boundary only after the enclosing
Runtime release has been authenticated and its exact ring bytes and digest
have been checked. Run the full canonical decode, curve, identity, and exact
prime-order subgroup validation before atomically activating the new
Runtime/ring. Any failure must leave the previously installed Runtime and
ring unchanged.

A retained validation receipt must be bound to all of:

- SHA-256 of the exact raw trust-ring bytes, not a path, timestamp, or length.
- Trust-ring format/version.
- Runtime release identity and authenticated release-manifest digest.
- Validator implementation/build identity.
- The result and scope of the completed full-key validation.

Reuse is permitted only if the receipt is integrity-protected by an
authenticated release or trusted installer state under an explicitly
reviewed threat model, and the current ring bytes hash to the exact recorded
digest. A digest alone identifies bytes; it does not prove that those bytes
were previously validated. Do not trust a writable cache flag or an
unauthenticated local receipt.

Any ring-byte change, key rotation, trust-ring format change, validator
change, or Runtime update must invalidate the receipt and require full
revalidation. Verify the receipt and exact byte digest before every reuse.
Do not treat matching path, modification time, file size, or an in-process
global as validation evidence.

## Caching recommendation

Request-local memoization keyed by exact bytes and validator identity is
lower risk, but it does not amortize validation of distinct keys across
requests. Persistent caching could avoid repeated full-ring work only after
the authenticated receipt lifecycle above is designed, implemented, tested,
and separately reviewed. Until then, do not persist a validated/not-validated
decision. Do not reduce subgroup validation or skip any mathematical
operation to meet a performance target.

The current project has no Runtime preflight, trust-ring parser, install
boundary, validation receipt, cache, or cache invalidation logic. This
document proposes no implementation or approval.
