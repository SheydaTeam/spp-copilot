# Compiler Architecture

## Pipeline

`Source -> ParserAdapter -> AST -> CompatibilityAnalyzer -> AstToIrTransformer -> Program IR -> IrValidator`

Parser AST objects never enter the IR. The compiler parses source without
execution and does not use regular expressions, `include`, `require`, or
`eval()`.

## Components

- `ParserAdapter`: nikic/PHP-Parser adapter with source-file context.
- `CompatibilityAnalyzer`: recursive AST validation with stable feature IDs.
- `FeatureRegistry`: centralized statuses and semantic constraints.
- `AstToIrTransformer`: parser-independent IR construction.
- `IrValidator`: structural validation of IR declarations and expression graphs.
- `Compiler`: orchestration and compilation exception handling.

## Current scope

The initial implementation supports a conservative subset of namespaces,
imports, scalar literals, named functions, basic classes, properties, methods,
typed parameters, assignments, binary/unary expressions, arrays, conditionals,
returns, throws, function calls, and static expression forms.

Traits, interfaces, closures, enums, attributes, generators, references,
anonymous classes, dynamic calls, dynamic properties, variable variables,
include/require, and `eval()` are rejected or deferred by the feature registry.

## Package boundary

Phase 1 emits no bytecode and creates no SPB package. It is the parser,
analyzer, IR, diagnostic, and validation foundation for later phases.
