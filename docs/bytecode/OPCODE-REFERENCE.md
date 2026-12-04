# SPP Bytecode Profile 1.0 Opcode Reference

The numeric IDs, operand layouts, and semantics in
[`ADR-013`](../architecture/ADR/ADR-013-BYTECODE-PROFILE.md) are normative.
This reference describes the profile currently implemented by the compiler.
It does not define an SPB serialization or execute instructions.

All instruction offsets are byte offsets from the start of one function's code
stream. Branch destinations are absolute offsets and must identify an
instruction boundary. A function begins with an empty operand stack.

| ID | Mnemonic | Operands | Stack effect | Control flow |
|---:|---|---|---|---|
| `0x00` | `NOP` | — | `0 → 0` | Fall through |
| `0x01` | `CONST` | Constant index: ULEB128 | `0 → 1` | Fall through |
| `0x02` | `LOCAL_GET` | Local index: ULEB128 | `0 → 1` | Fall through |
| `0x03` | `LOCAL_SET` | Local index: ULEB128 | `1 → 0` | Fall through |
| `0x04` | `DUP` | — | `1 → 2` | Fall through |
| `0x05` | `POP` | — | `1 → 0` | Fall through |
| `0x06` | `ADD` | — | `2 → 1` | Fall through |
| `0x07` | `SUB` | — | `2 → 1` | Fall through |
| `0x08` | `MUL` | — | `2 → 1` | Fall through |
| `0x09` | `DIV` | — | `2 → 1` | Fall through |
| `0x0A` | `CONCAT` | — | `2 → 1` | Fall through |
| `0x0B` | `EQ` | Comparison mode: `u8` (`0`) | `2 → 1` | Fall through |
| `0x0C` | `IDENTICAL` | — | `2 → 1` | Fall through |
| `0x0D` | `LT` | — | `2 → 1` | Fall through |
| `0x0E` | `JUMP` | Absolute code offset: ULEB128 | `0 → 0` | Branch only |
| `0x0F` | `JUMP_IF_FALSE` | Absolute code offset: ULEB128 | `1 → 0` | Branch or fall through |
| `0x10` | `FUNCTION_CALL` | Symbol index: ULEB128, argument count: ULEB128, call-site mode: `u8` | `argc → 1` | Fall through |
| `0x11` | `METHOD_CALL` | Method symbol index: ULEB128, argument count: ULEB128, call-site mode: `u8` | `receiver + argc → 1` | Fall through |
| `0x12` | `RETURN` | Value flag: `u8` (`0` or `1`) | `flag → terminal` | Terminal |
| `0x13` | `THROW` | — | `1 → terminal` | Terminal |
| `0x14` | `HALT` | — | `0 → terminal` | Terminal; rejected inside a function |

`u8` values are exact enumerations, not truthy/falsy fields. Call-site mode
`0` means weak and `1` means strict. The compiler emits `FUNCTION_CALL` only
for statically resolved functions in the same compiled program. It currently
does not generate `METHOD_CALL` or top-level `HALT`.

The operator IDs describe the approved value semantics in ADR-013. Runtime
execution and PHP-value compatibility are not implemented in Phase 2. Arrays,
object construction/property operations, native calls, closures, exception
regions, and type checks remain unassigned and must be rejected rather than
approximated.

Unknown and reserved IDs are invalid. Do not assign new IDs or change operand
layouts without an approved profile amendment.
