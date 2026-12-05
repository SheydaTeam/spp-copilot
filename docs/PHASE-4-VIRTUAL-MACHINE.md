# Phase 4 --- PHP Virtual Machine & Runtime Execution

## Role

Implement the SPP Virtual Machine in pure PHP. It must execute verified
SPB bytecode according to the approved opcode and semantic
specifications.

This is the core runtime. Do not broaden PHP language support beyond the
already implemented and tested compiler subset.

## 1. Mandatory review

Read all specifications, approved ADRs, opcode reference, package
format, verifier, Phase 1--3 implementation, and implementation status.

Confirm: - package signature verification works; - malformed packages
are rejected; - bytecode verifier is complete for implemented
instructions; - opcode stack effects and PHP semantics are documented.

If any prerequisite is missing, stop and report it.

## 2. Fixed constraints

-   PHP 8.0--8.5.
-   64-bit PHP only: `PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments
    are unsupported.
-   Runtime source parses on PHP 8.0.
-   PHP Runtime/VM; native PHP Sodium is mandatory for cryptographic
    verification. No proprietary extension or binary loader.
-   No Composer or shell requirement on customer host.
-   No `eval()` or generated PHP source execution.
-   No license code.
-   Package verification must finish before instruction execution.
-   Native Sodium preflight must finish before package signature verification
    or instruction execution. Failure is closed and no alternate verifier is
    attempted.
-   A future architecture preflight must check `PHP_INT_SIZE === 8` in the
    actual execution SAPI before loading a protected package, validating the
    trust ring or a custom Ed25519 public key, verifying a detached
    signature, or executing protected bytecode. Failure must stop processing
    with the proposed diagnostic `SPP-RT-PLATFORM-64BIT-REQUIRED`, subject to
    registry approval. Do not implement this preflight in this task.

## 3. Runtime architecture

Implement the approved runtime components: - Runtime bootstrap and
loader; - bounded package reader/validator integration; - execution
context; - call frames; - operand stack; - local variable storage; -
instruction decoder; - opcode dispatcher; - function invocation; -
class/object model as specified; - exception dispatcher; - native import
dispatcher interface; - runtime diagnostics and error mapping.

Use request-scoped state. Avoid mutable global VM state across requests.

## 4. Execution pipeline

Required order: 1. Resolve configured package path safely. 2. Read
bounded SPB header. 3. Validate format and compatibility. 4. Verify
section bounds and digests. 5. Verify package signature. 6. Validate
bytecode and references. 7. Initialize execution context. 8. Execute
entry point. 9. Release request-scoped references and temporary buffers
where practical.

Never execute a partially verified package.

## 5. VM semantics

Implement only approved opcodes. For every instruction, preserve: -
operand stack effects; - local-variable behavior; - PHP value
semantics; - evaluation order; - exception behavior; - function and
method call semantics; - branch behavior; - return behavior.

Do not emulate unsupported PHP semantics approximately. The compiler
should reject those constructs.

Explicitly test: - null, bool, int, float, string; - array key coercion
and ordering; - truthiness; - arithmetic and comparison; - strict
identity; - function argument handling; - return values; - object
identity and property access where supported; - exceptions and finally
behavior.

## 6. Resource limits

Implement hard, documented limits for: - package and section size; -
instruction count per execution; - operand stack depth; - call-frame
depth; - recursion; - VM-managed allocations; - string/constant sizes; -
execution steps.

Limits must fail deterministically. Do not silently disable them in
production. Avoid claiming these limits sandbox native PHP functions or
the whole WordPress process.

## 7. Runtime safety

-   Validate all indexes and offsets.
-   Reject unknown opcodes.
-   Do not trust package-provided counts for unbounded allocation.
-   Avoid arbitrary file access based on package strings.
-   Do not invoke arbitrary functions from untrusted names; use declared
    import descriptors.
-   Map runtime errors to stable diagnostics without exposing source.
-   Do not write decrypted payloads to disk by default.
-   Do not claim secure memory erasure.

## 8. Tests

Add tests for every implemented opcode, stack underflow/overflow,
invalid indexes, invalid branches, nested calls, recursion limits,
exceptions, finally, type behavior, arrays, object behavior, package
tampering, malformed SPB, and deterministic error codes.

Run the same suite on PHP 8.0--8.5.

Add end-to-end tests:
`PHP fixture → Compiler → IR → Bytecode → SPB → Signature verification → VM execution`.

Compare results with native PHP for every supported construct using
controlled fixtures.

## 9. Performance

Measure: - package load and verification time; - cold execution; - warm
execution; - instruction throughput; - memory use; - overhead compared
with native PHP.

Do not optimize before semantic tests pass. Any optimization must
preserve semantics and have regression tests.

## 10. Documentation

Create/update: - `docs/runtime/VM-ARCHITECTURE.md` -
`docs/runtime/EXECUTION-SEMANTICS.md` -
`docs/runtime/RESOURCE-LIMITS.md` - `docs/runtime/ERROR-MODEL.md` -
`docs/IMPLEMENTATION-STATUS.md`

## 11. Acceptance criteria

Phase 4 is complete only when: 1. runtime executes verified SPB
packages; 2. every implemented opcode has tests; 3. PHP semantic
differential tests pass for supported constructs; 4. resource limits
work; 5. invalid packages never reach execution; 6. runtime parses and
passes tests on PHP 8.0--8.5; 7. no `eval()` or generated-source
execution exists; 8. no license implementation exists; 9. end-to-end PoC
executes correctly.

Stop after Phase 4.
