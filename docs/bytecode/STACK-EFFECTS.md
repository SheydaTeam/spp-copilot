# Bytecode Stack Effects

This table is the implemented stack contract from
[`ADR-013`](../architecture/ADR/ADR-013-BYTECODE-PROFILE.md) and
`OpcodeRegistry`. Stack height is measured in values, not bytes. Every
function starts at height zero.

| Mnemonic | Inputs | Outputs | Additional rule |
|---|---:|---:|---|
| `NOP` | 0 | 0 | — |
| `CONST` | 0 | 1 | Constant index must exist |
| `LOCAL_GET` | 0 | 1 | Local index must be in range |
| `LOCAL_SET` | 1 | 0 | Pops and stores the top value |
| `DUP` | 1 | 2 | Replaces the top value with two copies |
| `POP` | 1 | 0 | Discards the top value |
| `ADD`, `SUB`, `MUL`, `DIV` | 2 | 1 | Consume left and right operands |
| `CONCAT` | 2 | 1 | Consume left and right operands |
| `EQ`, `IDENTICAL`, `LT` | 2 | 1 | Produce a comparison result |
| `JUMP` | 0 | 0 | No fall-through successor |
| `JUMP_IF_FALSE` | 1 | 0 | Pops the condition; has target and fall-through successors |
| `FUNCTION_CALL` | `argc` | 1 | Arguments are consumed and one result is produced |
| `METHOD_CALL` | `argc + 1` | 1 | Receiver and arguments are consumed; one result is produced |
| `RETURN` | Value flag (`0` or `1`) | 0 | Terminal instruction |
| `THROW` | 1 | 0 | Terminal instruction |
| `HALT` | 0 | 0 | Terminal instruction; invalid in function code |

The verifier propagates stack heights from each function entry. It rejects
underflow, paths that join with different heights, reachable fall-through past
the code end, and instructions unreachable from entry. A terminal operation
has no successor. This static analysis does not prove PHP value types,
exception behavior, or runtime safety.
