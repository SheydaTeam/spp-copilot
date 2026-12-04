# PHP Subset Specification

Status: **Proposed freeze for review**. No construct is implementation-approved
until the corresponding compiler ADR and tests are accepted.

Coverage labels:

- **Supported:** Semantic execution is required by MVP.
- **Limited:** Only a documented subset is supported.
- **Unsupported:** Parsing or analysis may reject or report it.
- **Deferred:** No MVP guarantee.

## Syntax and semantics

| Feature | Classification | Syntax coverage | Exact semantic contract | Complexity | Tests |
|---|---|---|---|---|---|
| Functions | Limited | Named functions, scalar parameters, scalar return values | No dynamic call discovery; VM exceptions preserve native caller semantics | High | declaration, call, recursion, return, argument errors |
| Namespaces | Limited | Qualified names and namespace declarations | Canonical resolved symbol names; no alias mutation at runtime | High | same-name symbols across namespaces |
| Imports (`use`) | Limited | Class/function/constant aliases | Imports resolve statically before VM execution | High | alias, conflict, missing symbol |
| Constants | Limited | Global and class constants of scalar type | Values immutable; type and name resolution deterministic | Medium | scalar, undefined, duplicate |
| Classes | Limited | Declaration, properties, methods, public/protected/private | Object identity and property semantics follow a documented VM model | Very high | instantiation, visibility, inheritance |
| Interfaces | Deferred | Declaration and implementation metadata | Initial MVP must reject unless native bridge requirements provide it | High | declaration and implementation mismatch |
| Traits | Unsupported | No semantic contract | Reject with unsupported-feature diagnostic | High | diagnostic, no partial compile |
| Inheritance | Limited | Single class inheritance | Constructor and method resolution must be deterministic | Very high | override, parent, constructor |
| Methods | Limited | Instance/static methods | Calls use resolved descriptors and enforce visibility | High | dispatch, static/instance mismatch |
| Properties | Limited | Typed scalar, array, nullable properties | Default values, visibility, and mutation are VM-managed | High | defaults, access, type mismatch |
| Visibility | Limited | public, protected, private | Protected/private enforcement applies across VM/native boundaries | High | permitted and denied access |
| Static members | Limited | Static properties and methods | Request state must not leak between VM contexts | Very high | state isolation, inheritance |
| Constructors | Limited | One constructor per class | Constructor argument and object initialization semantics | High | success, exception, missing args |
| Destructors | Deferred | No guarantee | Reject unless the VM semantics are approved | High | diagnostic |
| Magic methods | Deferred | No guarantee | Reject with unsupported diagnostic | Very high | diagnostic |
| Scalar types | Supported | bool, int, float, string | Match documented PHP coercion or strict rules explicitly | Medium | coercion, overflow, division |
| Nullable types | Limited | `?T` | Null only in the declared domain | Medium | null/non-null |
| Union types | Limited | Scalar union declarations | Runtime type checking must match native PHP for the declared subset | High | valid and invalid values |
| Intersection types | Unsupported | No semantic contract | Reject | Medium | diagnostic |
| Arrays | Limited | Indexed and associative arrays | Preserve key/value types and copy semantics defined by VM tests | High | sparse, mixed, nested, mutation |
| Expressions | Limited | Arithmetic, comparisons, logical, ternary, string concatenation | PHP coercion and precedence must be encoded explicitly | High | precedence, coercion, overflow |
| Closures | Limited | Captured variables and invocation | Capture-by-value/default semantics require VM verification | Very high | capture, mutation, invocation |
| Arrow functions | Limited | Single-expression closures | Same capture rules as closures | High | capture and invocation |
| Exceptions | Limited | throw, catch, finally | VM exception state must be bounded and not leak across requests | Very high | catch, finally, rethrow |
| Loops | Supported | while, do, for, foreach | Break/continue and foreach key/value semantics | High | nested loops, reference cases |
| Switch | Supported | non-matching, fallthrough, strict/loose cases | PHP switch semantics | Medium | fallthrough, mixed key types |
| Match | Limited | Non-default and default arms | Expression semantics, throws on no match | Medium | arm selection, no match |
| References | Unsupported | No MVP guarantee | Reject rather than approximate PHP reference behavior | Very high | diagnostic |
| Anonymous classes | Unsupported | No semantic contract | Reject | High | diagnostic |
| Generators | Deferred | No guarantee | Reject | Very high | diagnostic |
| Enums | Unsupported | No MVP guarantee | Reject until PHP 8.1+ semantics are specified | Very high | diagnostic |
| Attributes | Unsupported | No guarantee | Reject or preserve metadata only if approved | High | diagnostic |
| Reflection | Unsupported | No protected runtime reflection contract | Native bridge reflection must be explicitly allowlisted | High | denial test |
| Dynamic calls | Unsupported | Variable callable names | Reject; native calls use static descriptors | High | diagnostic |
| Dynamic properties | Unsupported | No guarantee | Reject unless PHP 8.2 compatibility policy permits a bridge only | High | deprecation and denial test |
| Variable variables | Unsupported | No guarantee | Reject | High | diagnostic |
| Include/require | Unsupported | Protected source cannot execute uploaded/source PHP | Reject protected include/require; native module loading is separate | High | inclusion denied |
| Eval | Unsupported | Forbidden | Reject, no generated-source execution | Low | payload rejection |

## Cross-cutting semantic rules

- Compiler host PHP and runtime target PHP are separate compatibility domains.
- Unsupported constructs must fail compilation with source diagnostics.
- Parsing support alone is not semantic support.
- Native bridge calls must use allowlisted import descriptors.
- Resource limits must be specified and tested before runtime implementation.
