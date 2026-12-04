# Compiler Feature Registry

The registry is the source of truth for source-feature status and semantic
constraints. Front-end parsing/IR representation is not the same as
executable bytecode support. The Phase 2 generator implements only the
explicit executable subset documented below; it rejects IR outside that
subset.

## Status policy

| Status | Meaning |
|---|---|
| SUPPORTED | The construct has a frozen implementation contract at the stated layer |
| LIMITED | Only the described syntax, representation, or execution subset is accepted |
| UNSUPPORTED | Rejected with a diagnostic |
| DEFERRED | No implementation guarantee; support requires a later phase/profile |

## Current entries

| Feature | Status | Current boundary |
|---|---|---|
| Namespaces/imports | LIMITED | Separate modules and static name/alias data; only internal function calls are executable |
| Named functions | LIMITED | Function declarations and direct internal calls; external/native calls are rejected |
| Constants | UNSUPPORTED | Named declarations/lookups have no executable IR semantics; literal `true`, `false`, and `null` remain literals |
| Classes/properties/methods | LIMITED | Metadata can be represented; class execution is rejected by bytecode generation |
| Interfaces | DEFERRED | No verified executable contract |
| Traits | UNSUPPORTED | Composition is not represented |
| Scalar/nullable/union types | LIMITED | Type descriptors are preserved; VM enforcement is not implemented |
| Intersection types | UNSUPPORTED | Rejected before transformation |
| `strict_types` | LIMITED | Literal `0`/`1` is recorded per module and as call-site metadata |
| Arrays | LIMITED | Some array nodes are represented in IR; profile 1.0 has no array opcodes |
| Control flow | LIMITED | `if`/`else` branches only; loops, switch, break, and continue are rejected |
| `match` | DEFERRED | No profile 1.0 lowering |
| Exceptions | LIMITED | `throw` lowers to `THROW`; try/catch/finally is not supported |
| Closures | DEFERRED | Capture semantics are not implemented |
| References/variadics | UNSUPPORTED | Rejected until aliasing and argument semantics are represented |
| Dynamic calls/properties | UNSUPPORTED | Statically named calls only; dynamic members are rejected |
| `eval`, include, require | UNSUPPORTED | Runtime source execution is forbidden |
| Generators | DEFERRED | Suspension semantics are not implemented |
| Enums | UNSUPPORTED | Rejected by compatibility analysis |
| Attributes | UNSUPPORTED | Rejected by compatibility analysis |
| Anonymous classes | UNSUPPORTED | Rejected by compatibility analysis |
| Module-level executable code | UNSUPPORTED | No module initializer contract |
| Unlowered AST statements | UNSUPPORTED | Rejected instead of silently omitted |

`FeatureRegistry::all()` exposes the stable IDs and exact constraints. Tests
and code-generation diagnostics remain authoritative for whether an IR node
has an executable profile 1.0 lowering.
