# AST Transformation

The transformer maps approved nikic/PHP-Parser AST nodes into explicit IR
classes.

## Resolution rules

- Namespace declarations are stored canonically.
- Class, function, and constant imports retain kind, full name, and alias.
- Function-call IR preserves fully-qualified and `namespace\`-relative name
  markers so code generation cannot bind them as ordinary namespace-relative
  names.
- Function and method parameters retain type, default, reference, and variadic
  metadata.
- Scalar, array, assignment, binary, unary, call, branch, return, and throw
  nodes lower explicitly.
- Unsupported constructs are rejected before transformation by the compatibility
  analyzer.
- The transformer reads `declare(strict_types=1)` as module metadata only.
  The absence of a declaration always produces `typingMode: weak`.
- Named constant fetches are rejected by compatibility analysis. `true`,
  `false`, and `null` are lowered as literals.

## Source locations

Every IR node retains a source range. Line information comes from parser nodes;
column precision is bounded and will be improved in a later phase.
