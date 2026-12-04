# Bytecode Operand Encoding

The normative profile is
[`ADR-013`](../architecture/ADR/ADR-013-BYTECODE-PROFILE.md). These rules
describe the in-memory instruction encoding used by the Phase 2 assembler and
decoder; they are not the SPB section serialization.

## Instruction layout

An instruction consists of one unsigned opcode byte followed immediately by
its operands in registry order. There is no padding or alignment. The decoder
must consume the complete instruction stream; unknown opcodes, truncated
operands, and trailing incomplete instructions are rejected.

Operand kinds:

| Kind | Encoding | Constraints |
|---|---|---|
| `u8` | One byte | The opcode defines the valid enumerated values |
| `uleb` | Canonical unsigned LEB128 | At most five bytes; value at most `0xffffffff` |

## Canonical ULEB128

Each byte contributes its low seven bits. The high bit indicates that another
byte follows. The least significant group is encoded first. Encodings must use
the shortest possible byte sequence.

Examples:

| Value | Bytes (hex) |
|---:|---|
| `0` | `00` |
| `127` | `7F` |
| `128` | `80 01` |
| `16384` | `80 80 01` |

Reject values outside the unsigned 32-bit range, encodings longer than five
bytes, a fifth payload greater than `0x0f`, truncated encodings, and non-shortest
forms such as `80 00` for zero. Index validity is checked separately against
the referenced pool or descriptor table.

## Branch offsets

Branch operands are absolute byte offsets from the beginning of the containing
function code stream, encoded as ULEB128. They are not instruction indexes or
relative displacements. Each target must be an instruction boundary inside
that function. The assembler resolves labels to these offsets; the verifier
independently checks the resulting target.

## Profile-specific fields

- Constant, local, symbol, and branch indexes use ULEB128.
- `EQ` accepts only mode `0`.
- Call-site typing mode accepts `0` (weak) or `1` (strict).
- `RETURN` accepts value flag `0` or `1`.
- Every other `u8` value is invalid unless a later approved profile explicitly
  assigns it.

Function/class descriptors and constant-pool serialization are not encoded by
this instruction codec. Their bounds and type constraints are validated by
the in-memory bytecode verifier.
