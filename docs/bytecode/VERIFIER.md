# Bytecode Verifier

`BytecodeVerifier` validates a `BytecodeProgram` before the generator returns
it. The verifier is also callable independently so malformed in-memory
artifacts can be tested. It is not a package reader or runtime sandbox.

## Validation performed

- Constant entries use an approved scalar/null tag and a value of the matching
  PHP type.
- Function and class descriptor symbol references are in range and match
  declared names where applicable; duplicate function descriptor symbols are
  rejected.
- Function parameter/return and property type descriptors have the expected
  shape; parameter defaults and property defaults reference existing constants.
- Method and function descriptors reference existing symbols/functions. A
  method's optional `functionIndex` is an index into the function descriptor
  list, while `METHOD_CALL` refers to the method's symbol index.
- Every instruction decodes to a known profile-1.0 opcode with canonical,
  bounded operands.
- Constant, local, function, method, and symbol references are valid.
- `EQ`, call-site typing mode, and `RETURN` flags use approved values.
- Branch targets point to instruction boundaries within the same function.
- Source-map keys are instruction boundaries and values are source ranges.
- Stack analysis rejects underflow, inconsistent join heights, reachable
  fall-through beyond the code stream, and unreachable instructions.
- `HALT` is rejected in function code.

## Control-flow analysis

Each function is analyzed from its first instruction at stack height zero.
Successors are determined by the opcode's control-flow class: ordinary
instructions fall through, `JUMP` transfers only to its target, and
`JUMP_IF_FALSE` transfers to both the target and the next instruction.
`RETURN`, `THROW`, and `HALT` are terminal. Every reachable successor must
begin at a decoded instruction, and all incoming heights at a join must agree.

## Scope and limitations

Phase 2 has no serialized SPB sections, exception table, or VM execution.
Accordingly, this verifier does not validate serialized section ranges,
exception-region ranges, runtime values, PHP operator behavior, or execution
security. Class descriptors can be inspected, but class code generation and
execution are not enabled. The verifier's checks establish structural
well-formedness only; valid bytecode is not a security sandbox.
