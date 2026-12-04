# Intermediate Representation Specification

IR nodes are PHP classes under `Spp\Compiler\Ir`. Parser AST objects are
excluded.

## Node families

- Program, Module, ImportDeclaration
- FunctionDeclaration, Parameter, MethodDeclaration, PropertyDeclaration
- ClassDeclaration, TypeDescriptor
- Literal, Variable, Assignment, BinaryOperation, UnaryOperation
- Call, ArrayLiteral, IfStatement, ReturnStatement, ThrowStatement
- Module typing metadata: `typingMode` is `weak` or `strict`

The module mode records the source unit's `strict_types` declaration. It never
requires or injects the declaration. Call-site mode will be added by later IR
phases and must remain separate from callee-module mode.

## Determinism

Node arrays contain stable keys, declarations, and source ranges. Identical
source and parser configuration should produce deterministic serialized IR.

## Validation

`IrValidator` checks:

- non-empty function, class, method, property, and parameter names;
- valid parameter and declaration children;
- valid expression graphs;
- non-empty call argument graphs.

The validator does not infer runtime semantics not approved for later phases.
