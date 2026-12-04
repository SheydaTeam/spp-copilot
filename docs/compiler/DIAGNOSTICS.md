# Compiler Diagnostics

Diagnostics contain:

- stable code;
- severity;
- message;
- source file;
- source range;
- feature ID;
- explanation;
- optional suggested correction.

## Codes

- `SPP-PARSE-001`: PHP parser syntax error.
- `SPP-UNSUPPORTED-001`: Feature is unsupported or deferred.
- `SPP-IR-001`: Transformer has no contract for an expression.
- `SPP-IR-VALIDATION-001`: IR structural validation failure.
- `SPP-SOURCE-001`: Source file could not be read.

Internal exceptions are not exposed as normal diagnostics.
