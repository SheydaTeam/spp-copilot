# Test Strategy

## Test domains

| Domain | Required coverage |
|---|---|
| Parser | PHP 8.0 syntax; supported subset; deterministic diagnostics |
| Analyzer | Feature registry; symbol resolution; type and namespace checks |
| IR | Stable node contract; deterministic serialization; invalid IR rejection |
| Bytecode | Opcode coverage, labels, stack effects, verifier, disassembler |
| Package | Header, directory, bounds, digest, signature, format/Runtime compatibility |
| Signature | Tampering, wrong key, malformed signature, canonical signing |
| VM | Dispatch, calls, objects, exceptions, state isolation, resource limits |
| PHP semantics | coercion, precedence, arrays, closures, exceptions, visibility |
| Native bridge | allowlist, descriptor identity, return values, callback lifecycle |
| WordPress | hooks, filters, callback removal, activation, frontend/admin behavior |
| Fuzzing | Parser, IR, bytecode decoder, package reader, native descriptors |
| Benchmarks | compile time, package verification, cold/warm VM, peak memory |

## PHP compatibility matrix

| Version | Compiler host | Target semantics | Runtime parse/execution |
|---|---|---:|---|
| 8.0 | Required | Required | Required |
| 8.1 | Required | Required | Required |
| 8.2 | Required | Required | Required |
| 8.3 | Required | Required | Required |
| 8.4 | Required | Required | Required |
| 8.5 | Required | Required | Required |

The table describes the intended future CI contract. It is not a claim of
tested compatibility. Until environments and CI exist, mark versions
`NOT TESTED`.

## Test invariants

- Runtime source must parse on PHP 8.0.
- No test may use `eval()` or execute generated PHP source.
- Every malformed input must be rejected before VM execution.
- Private signing material must never be included in build artifacts.
- Request-scoped state must not leak between VM executions.
- Native imports must be allowlisted.
- Tests must use real source fixtures and inspect actual package bytes.

## Required fixtures

1. Minimal scalar function.
2. Namespace and alias resolution.
3. Class with constructor and methods.
4. Array and loop behavior.
5. Exception/catch/finally.
6. Closure and arrow function if approved.
7. Unsupported construct diagnostics.
8. WordPress action/filter and callback removal.
9. Corrupted and modified SPB.
10. Missing Runtime and missing package.

## Minimum evidence

Every verification run must record command, environment, PHP version, result,
and relevant logs. A summary without reproducible output is insufficient.
