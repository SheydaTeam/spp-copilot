# Compiler Feature Registry

The registry is the source of truth for supported, limited, unsupported, and
deferred AST feature statuses.

## Initial status policy

| Status | Meaning |
|---|---|
| SUPPORTED | The construct has a frozen implementation contract in this phase |
| LIMITED | Only explicit syntax and semantics are accepted |
| UNSUPPORTED | Build-time rejection with an actionable diagnostic |
| DEFERRED | No implementation guarantee; rejection or delayed support |

## Implemented entries

Feature IDs include namespaces, imports, constants, functions, classes,
interfaces, traits, scalar types, arrays, control flow, match, exceptions,
closures, references, dynamic calls, eval, generators, enums, attributes,
anonymous classes, variable variables, and dynamic properties.

The exact implementation status is available from `FeatureRegistry::all()`.
Status names are uppercase and stable.
