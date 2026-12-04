# ADR-005: Encryption and Key Management for MVP

- **Status:** Proposed
- **Decision:** Encryption disabled for MVP

## Context

Phase 3 explicitly allows encryption only with an approved key-management
model.

## Problem

No viable protection boundary or key distribution model can be inferred from
the repository.

## Options

1. Signed plain bytecode only.
2. Product-specific runtime-wrapped keys.
3. Server-side or license-coupled key delivery.

## Recommendation

Keep encryption disabled for MVP. Ship signed, unencrypted SPB bytecode and
document that signatures provide authenticity and integrity, not secrecy.

## Consequences

The MVP increases reverse-engineering cost through bytecode but not through
content encryption.

## Security implications

No content key should be stored in SPB or the Runtime. Package signing remains
mandatory.

## Performance implications

No decryption pass is required.

## Compatibility implications

The format must reserve and reject encryption fields unless an approved future
ADR changes the package contract.
