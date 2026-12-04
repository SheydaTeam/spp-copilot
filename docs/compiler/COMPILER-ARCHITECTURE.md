# Compiler Architecture

## Pipeline

`Source -> ParserAdapter -> AST -> CompatibilityAnalyzer -> AstToIrTransformer -> Program IR -> IrValidator -> BytecodeGenerator -> BytecodeVerifier`

Parser AST objects never enter the IR. The compiler parses source without
execution and does not use regular expressions, `include`, `require`, or
`eval()`.

## Components

- `ParserAdapter`: nikic/PHP-Parser adapter with source-file context.
- `CompatibilityAnalyzer`: recursive AST validation with stable feature IDs.
- `FeatureRegistry`: centralized statuses and semantic constraints.
- `AstToIrTransformer`: parser-independent IR construction.
- `IrValidator`: structural validation of IR declarations and expression graphs.
- `BytecodeGenerator`: lowers only the approved executable IR subset to profile 1.0.
- `BytecodeVerifier`: validates generated or supplied in-memory bytecode structures.
- `BytecodeDisassembler`: renders functions, instructions, constants, symbols, and source locations for development.
- `Compiler`: orchestration and compilation exception handling.

## Current scope

The front end can represent a conservative subset of namespaces, imports,
scalar literals, named functions, class metadata, properties, methods, typed
parameters, assignments, binary/unary expressions, arrays, conditionals,
returns, throws, and calls in IR. Representation does not imply execution.

Profile 1.0 code generation supports function descriptors, scalar/null
literals, local reads/writes, approved binary operators, internal statically
resolved function calls, `if`/`else`, return, and throw. Arrays, unary
operators, property/method execution, classes, external calls, and other
unsupported IR fail with diagnostics rather than being approximated.

Traits, interfaces, closures, enums, attributes, generators, references,
anonymous classes, dynamic calls, dynamic properties, variable variables,
include/require, and `eval()` are rejected or deferred by the feature registry.

## Package boundary

Phase 2 emits an in-memory bytecode artifact for inspection and tests. It does
not serialize an SPB package or execute bytecode in a VM.
