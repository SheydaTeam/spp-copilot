# Sheyda PHP Protector (SPP)

## Technical Requirements & Architecture

**Document status:** Revised architecture baseline\
**Specification version:** 1.1\
**Runtime target:** PHP 8.0--8.5\
**PHP architecture:** 64-bit only; `PHP_INT_SIZE MUST equal 8.`\
**Execution model:** PHP Runtime and VM; native PHP Sodium extension
required; no proprietary extension, binary loader, or shell access\
**Licensing:** Externalized to راست‌چین (RTL-Theme); SPP does not
implement license validation

## 1. Purpose and scope

Sheyda PHP Protector protects the implementation of PHP products
distributed to customer-controlled WordPress hosting environments. Its
purpose is code protection, not licensing, entitlement management,
activation control, or payment enforcement.

SPP compiles an explicitly supported subset of PHP into a versioned
proprietary bytecode package (`.spb`) and executes it using a PHP
Virtual Machine implemented in PHP.

The system aims to: - prevent direct reading and straightforward copying
of original PHP source; - increase the cost of static analysis and
reverse engineering; - make automated reconstruction less reliable by
distributing bytecode rather than source; - detect package corruption
and unauthorized modification; - integrate with WordPress, WooCommerce,
and Elementor through a controlled native-PHP bridge.

SPP must not claim that reverse engineering is impossible. A customer
who controls the server can inspect or modify the PHP runtime and
observe execution. The design raises the effort and skill required; it
does not create a tamper-proof environment.

## 2. Explicit non-goals

The following are outside SPP: - license activation, license
verification, lease issuance, offline license grace, domain binding,
installation identity, revocation, entitlement checks, and license
recovery; - payment, customer account, subscription, or marketplace
order logic; - a remote execution service required for core product
functionality; - a complete implementation of the PHP language; - a
security sandbox for running untrusted third-party code; - protection of
public assets such as CSS, JavaScript, images, fonts, and translation
files unless a separate product requirement is approved.

**Licensing boundary:** Products continue to use the official راست‌چین
licensing mechanism. The product's normal integration with that
mechanism remains a product/marketplace concern. SPP must neither
duplicate nor replace it. The exact راست‌چین API, SDK, hooks, and failure
semantics must be taken from its official integration documentation;
this specification intentionally does not invent endpoints or protocol
details.

## 3. Fixed architectural decisions

  -----------------------------------------------------------------------
  Concern                             Decision
  ----------------------------------- -----------------------------------
  Minimum customer PHP version        PHP 8.0

  Maximum supported customer PHP      PHP 8.5
  version                             

  Required PHP integer width          64-bit only; `PHP_INT_SIZE MUST
                                      equal 8.` 32-bit PHP environments
                                      are unsupported.

  Runtime implementation              PHP Runtime and VM; Native Sodium
  required for cryptography

  Required PHP extension              Native PHP `sodium` extension

  Required binary loader              No

  Required shell access on customer   No
  host                                

  Core execution location             Customer server (local)

  Remote execution                    Not required

  PHP language coverage               Explicit, tested subset

  Executable representation           SPP bytecode in `.spb` package

  VM execution                        Interpreter written in PHP; no
                                      `eval()`

  Package integrity                   SHA-256 digests and Ed25519
                                      signature

  Payload confidentiality             Optional authenticated encryption,
                                      subject to key-management ADR

  Licensing                           راست‌چین, external to SPP
  -----------------------------------------------------------------------

PHP 8.0--8.5 support means the same supported product package must run
correctly on each declared PHP minor version, unless a package manifest
explicitly narrows its compatibility range. It does not mean every PHP
8.x language feature is supported by the compiler. Supported PHP versions
require 64-bit PHP; PHP 8.0--8.5 support does not include 32-bit platforms.

## 4. System components

1.  **Compiler** --- parses source, checks the supported PHP subset,
    lowers AST to IR, and emits bytecode.
2.  **Package builder** --- assembles metadata, bytecode, symbol tables,
    imports, optional source maps, hashes, and signature.
3.  **Runtime bootstrap** --- loads the SPP runtime and registers
    protected modules.
4.  **Package reader/verifier** --- validates bounds, format version,
    digests, and signature before execution.
5.  **Virtual Machine** --- interprets bytecode in request-scoped
    execution contexts.
6.  **Native bridge** --- mediates calls to approved PHP functions,
    classes, objects, and WordPress APIs.
7.  **WordPress adapter** --- integrates plugin/theme lifecycle, hooks,
    callbacks, and diagnostics.
8.  **Build/key infrastructure** --- holds release signing keys and
    produces reproducible protected packages.

There is no SPP licensing server or licensing subsystem.

## PHP scalar typing and `strict_types` policy

`declare(strict_types=1)` is **optional**, never a prerequisite for compiling a PHP source file or a product.

- A source file without a `strict_types` declaration uses PHP's default weak scalar typing semantics.
- A source file with `declare(strict_types=1)` uses strict scalar typing semantics for calls made from that source file, according to PHP's call-site rules.
- The compiler must not inject, prepend, or require `declare(strict_types=1)` in user source.
- The compiler must preserve the original source unit's typing mode and the call-site typing mode for every relevant call. It must not infer strictness from the project, package, directory, or another source unit.
- Cross-file calls must preserve the typing mode of the caller, not silently inherit the callee file's mode.
- Calls crossing the VM/native PHP bridge must preserve PHP-compatible scalar argument and return-type behavior. If the current bridge cannot faithfully preserve a particular case, the compiler must reject that case with a dedicated, actionable diagnostic rather than changing behavior.
- The absence of `strict_types` is not an unsupported feature and must never produce a declaration/linking diagnostic.
- Tests must include weak-mode and strict-mode callers, weak-mode and strict-mode callees, cross-file calls, native PHP imports, scalar parameters, scalar return types, and boundary values. Compare observable behavior with native PHP on every supported PHP version.
- This policy does not require the compiler to support every PHP construct. Genuine unsupported syntax or semantics must still be rejected precisely.

The implementation must treat typing mode as a PHP semantic property, not as a source-format validation rule.

## 5. Build and deployment environments

### 5.1 Compiler/build environment

-   PHP 8.2+ is recommended for the compiler toolchain.
-   Composer may be used for development/build dependencies.
-   Use a real PHP parser such as `nikic/PHP-Parser`; never parse PHP
    with regular expressions.
-   Build dependencies are not required on customer hosting.
-   The release signing private key is available only in controlled
    release infrastructure.
-   Builds should be deterministic where practical.
-   CI must test generated packages against every supported runtime
    version: PHP 8.0, 8.1, 8.2, 8.3, 8.4, and 8.5.

### 5.2 Customer environment

-   PHP 8.0 through PHP 8.5.
-   `PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.
-   Standard WordPress-compatible web server and PHP SAPI.
-   No proprietary PHP extension or binary loader.
-   The native PHP `sodium` extension is mandatory for protected execution.
    It must be loaded in the actual website SAPI (PHP-FPM, Apache module, or
    the configured web SAPI); a CLI check alone is not sufficient.
-   The linked libsodium version must be 1.0.18 or later and expose the
    required native Ed25519 APIs.
-   No Composer or shell requirement.
-   Runtime files are shipped with the protected product.
-   Writable storage is not required for licensing by SPP. Any cache
    must be optional, bounded, and used only for runtime performance.
-   Outbound HTTPS is not required for SPP code execution.

The extension requirement applies to the actual PHP SAPI serving the
WordPress site. CLI and PHP-FPM/Apache configurations can load different
extensions and PHP builds, so CLI success is not sufficient proof for a
website. The architecture requirement applies to the actual PHP SAPI
executing the protected product. Future Runtime preflight is authoritative
for protected execution and must check `PHP_INT_SIZE === 8` and Native Sodium
in that SAPI before loading protected artifacts or executing protected code.
Customers and hosting providers must check the web SAPI's PHP version,
`PHP_INT_SIZE`, Native Sodium extension status, and required native Sodium
functions. Do not expose a public `phpinfo()` page; use a restricted,
temporary diagnostic or provider-side check and remove it afterward.
Customers whose host does not provide Native Sodium or 64-bit PHP must ask
the provider whether the website SAPI can be configured compatibly or move
the product to a compatible environment. SPP does not promise that shared
hosting providers support these configurations.

### 5.3 Runtime compatibility policy

The Runtime source must be syntactically valid on PHP 8.0. It may use
only PHP APIs available in PHP 8.0, plus the required native Sodium
extension APIs documented by ADR-003. Cryptographic operations must not
have a fallback. CI must execute the complete Runtime and Native Sodium
compatibility suites on 64-bit PHP 8.0--8.5. `PHP_INT_SIZE MUST equal 8.`
32-bit PHP environments are unsupported.

The compiler may understand newer syntax only when it can lower that
syntax into semantics supported by the runtime. The compiler must reject
syntax or semantics it cannot faithfully preserve.

## 6. High-level build and execution flow

1.  Developer selects source files and protection configuration.
2.  Compiler parses PHP source into AST.
3.  Compatibility analyzer validates syntax and semantic constraints.
4.  AST is lowered into a PHP-version-independent SPP IR.
5.  IR is validated and translated into bytecode.
6.  Package builder writes `.spb` sections and metadata.
7.  Package builder calculates section digests and signs the canonical
    package representation.
8.  Runtime validates package structure, compatibility, digests, and
    signature.
9.  Runtime decrypts protected sections if encryption is enabled and a
    valid key-delivery design exists.
10. VM executes bytecode and uses the native bridge for explicitly
    described native PHP interactions.

No license check appears in this flow. A product may independently run
its راست‌چین integration according to راست‌چین's official requirements.

## 7. Security model and trust boundaries

### 7.1 Protected assets

-   original PHP source and implementation details;
-   proprietary algorithms and business logic;
-   package integrity and authenticity;
-   release signing private keys;
-   build configuration and source maps.

### 7.2 Adversary assumptions

Assume an attacker may: - download and inspect every distributed product
file; - read the complete PHP runtime; - run the product under a
debugger or instrumented PHP environment; - modify local files and
runtime code; - inspect inputs, outputs, memory-visible values, and
native bridge calls; - use static and AI-assisted reverse engineering.

Do not assume the customer host is trusted.

### 7.3 Security properties

SPP provides: - source transformation into non-source bytecode; - signed
package integrity and publisher authenticity; - bounded package parsing
and strict rejection of malformed input; - reduced exposure of source-level
names and structure, according to compiler policy.

SPP cannot guarantee: - secrecy from an administrator with full control
of the host; - prevention of runtime patching; - prevention of all
dynamic observation or reconstruction; - confidentiality of data that
must be exposed to PHP or WordPress APIs; - prevention of all copying
after a package has been legitimately delivered.

### 7.4 Cryptography

-   SHA-256 for content digests.
-   Ed25519 for package signatures.
-   The only Runtime Ed25519 verification backend is the native PHP
    `sodium_crypto_sign_verify_detached()` API. Native Sodium is mandatory;
    no Composer package, Sodium Compat, Pure-PHP, WordPress compatibility,
    OpenSSL, FFI, or custom cryptographic fallback is permitted.
-   Before package verification or bytecode execution, Runtime must confirm
    `extension_loaded('sodium')`, required native function origins and
    constants, and libsodium >=1.0.18, then run its Native Sodium
    self-test. A userland function with a Sodium-like name is not sufficient.
-   Runtime release-manifest, release-key transition, recovery-key, and
    offline-update signatures use the same direct native API.
-   ADR-004's strict Ed25519 public-key validation contract remains
    mandatory and is validated separately from signature verification.
-   Encryption is disabled for MVP. AES-256-GCM must not be implemented or
    enabled without a separate approved key-management decision.
-   Never invent cryptographic algorithms.
-   Signing and encryption keys are separate.
-   The private signing key must never be shipped.
-   A public verification key may be embedded in the runtime.
-   A signature authenticates the package; it does not hide bytecode.
-   Encryption is not a substitute for a sound key-delivery design. A
    universal decryption secret embedded in the distributed runtime is
    recoverable and must not be presented as strong protection.

## 8. PHP subset and semantics

The supported subset is defined in `BYTECODE-SPEC.md`. Each feature must
have: - parser support status; - exact semantic contract; - lowering
rules; - runtime behavior; - PHP 8.0--8.5 compatibility tests; -
documented exclusions.

Initial scope should prioritize ordinary plugin architecture:
namespaces, classes, methods, properties, interfaces, traits,
scalar/array values, control flow, exceptions, closures within explicit
constraints, and WordPress callbacks.

Unsupported constructs must produce actionable build errors. Silent
semantic changes are forbidden.

## 9. WordPress integration

The VM does not virtualize WordPress. WordPress remains native PHP.
Protected code calls WordPress through the native bridge.

Required initial integration coverage: - `add_action()` /
`add_filter()`; - callback argument counts and return values; - callback
identity and `remove_action()` / `remove_filter()`; - closures and
callable wrappers; - plugin bootstrap and lifecycle hooks; - WordPress
error handling and logging; - representative WooCommerce and Elementor
integrations.

A passing simple hook test is not sufficient evidence of full WordPress
compatibility.

WordPress may load its bundled Sodium compatibility layer when the native
extension is absent. SPP must still require `extension_loaded('sodium')` and
confirm the required functions are internal functions from that extension.
WordPress userland compatibility functions/classes do not satisfy the
requirement and must not be called by SPP. When Native Sodium is loaded, SPP
calls the native PHP API directly.

## 10. Performance and operational requirements

-   Runtime must avoid parsing PHP source at customer request time.
-   Package verification may be cached only with a defined integrity and
    invalidation strategy.
-   Execution contexts must be request-scoped.
-   Cache sizes, package sizes, instruction counts, stack depth,
    recursion, and allocations must be bounded.
-   Do not persist decrypted bytecode by default.
-   Diagnostics must identify product, package, compiler, runtime, PHP
    version, and a non-sensitive error code.
-   Never log private keys, plaintext secrets, or full decrypted
    payloads.

## 11. Failure behavior

-   Invalid signature or digest: reject package execution.
-   Missing, disabled, non-native, or insufficient-version PHP Sodium:
    reject protected execution before package verification or bytecode
    execution with diagnostic
    `SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED`. No fallback is attempted.
-   Unsupported SPB format: report a compatibility error.
-   Malformed or out-of-bounds section: reject before execution.
-   Unsupported bytecode opcode: reject package.
-   PHP version outside manifest range: report a clear compatibility
    error.
-   Missing, disabled, or non-native Sodium: fail protected execution
    before package verification or bytecode execution, report
    `SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED`, and do not try a fallback.
-   VM/native bridge failure: map to a deterministic protected-runtime
    exception without exposing source.
-   راست‌چین license failure: handled by the product's official راست‌چین
    integration, not by SPP.

## 12. Definition of done

MVP is complete only when: - a documented PHP subset compiles and
executes correctly; - unsupported syntax is rejected with useful
diagnostics; - package tampering is detected before execution; - runtime
and native Sodium pass the PHP 8.0--8.5 test matrix; - no SPP-specific
extension, binary loader, Composer, or shell is required on customer hosting;
the Native PHP Sodium extension is available in the website SAPI; - WordPress
hook/callback integration passes automated tests; - representative real
plugin classes run correctly; - performance is measured against native
PHP; - threat model and known limitations are documented; - no SPP
licensing server, lease, activation, or offline-license code remains.

## Atomic Compilation, Complete Coverage, and Fail-Closed Output

### 1. Atomic Compilation

Each selected PHP source file is one indivisible compilation unit.

- The compiler must analyze and compile the complete PHP file as a single unit.
- A file must never be split into independently accepted protected and unprotected regions.
- All declarations and executable constructs belonging to the file must be included in that unit, including namespaces, imports, classes, interfaces, traits, enums, functions, constants, properties, methods, closures, attributes, and top-level statements, subject to the supported PHP subset.
- The compiler may use internal AST/IR partitions, basic blocks, functions, or sections. Such internal partitioning does not permit partial source-file acceptance.
- A successful result for a source file means the entire source file passed analysis, linking, transformation, bytecode generation, package construction, and verification.

### 2. Complete Coverage

For every successfully protected PHP file:

- Every executable PHP construct and every product-code declaration in that file must be represented in the protected SPB bytecode or in an explicitly specified non-executable metadata field.
- Inline HTML/text emitted by a PHP file, when part of its runtime behavior, must be represented in the protected package as data/instructions. It must not be copied as executable or behavior-bearing plaintext into the generated bootstrap.
- The generated bootstrap must not contain original function bodies, class/method bodies, business rules, product algorithms, or other original executable product logic.
- The compiler must not silently omit AST nodes, statements, declarations, branches, expressions, callbacks, or exception-handling regions.
- Comments, formatting, and whitespace that have no runtime effect need not be encoded. Required WordPress plugin-header metadata is a narrowly scoped exception and may be retained in the bootstrap as metadata/comments solely for WordPress discovery. It must not be used to retain executable product logic.
- Any additional plaintext metadata retained outside SPB must be explicitly enumerated in the artifact specification and must not contain executable product behavior.

### 3. Fail Closed

If any part of a selected PHP file cannot be parsed, analyzed, linked, transformed, represented in bytecode, packaged, or verified correctly:

- Reject the entire file as a compilation unit.
- Do not emit a successful bootstrap or publish an SPB for that file.
- Do not fall back to copying the original PHP file, emitting a partially protected file, or generating a mixed protected/unprotected bootstrap.
- Return a precise diagnostic identifying the file, source location when available, unsupported construct/semantic, and remediation.
- A build containing multiple PHP files must report per-file diagnostics and must not report the complete build as successful if any required PHP file failed.
- For ZIP input, preserve non-PHP entries according to the ZIP artifact contract, but reject the complete requested ZIP build if any selected PHP entry fails. Do not silently leave a failed PHP source entry unprotected in the output archive.
- Temporary partial artifacts may exist only in an isolated staging workspace and must be removed or quarantined on failure. They must never be published as a successful deployment.

### 4. Generated Bootstrap Contract

A generated PHP bootstrap is a minimal loader/dispatcher, not a transformed source file.

It may only:
- preserve the minimum required WordPress plugin-header metadata for plugin discovery on the designated entry file;
- resolve its own product-relative Runtime and matching SPB paths safely;
- perform minimal existence/identity checks required to call the official Runtime API;
- invoke the documented Runtime API to load and execute the corresponding protected unit;
- return/propagate the result or failure according to the Runtime API contract.

It must not:
- contain original product logic or source function/class/method bodies;
- contain copied executable statements from the source file;
- contain bytecode, a second VM, a second package verifier, or duplicated package-verification logic;
- use `eval()`, `assert()` as a code-execution mechanism, dynamic PHP source generation, or another mechanism to execute reconstructed source;
- contain private signing keys, embedded decryption secrets, or licensing logic;
- silently execute an original source fallback if Runtime/SPB loading fails.

The Runtime is responsible for package parsing, integrity/authenticity verification, compatibility checks, bytecode loading, and VM execution before protected code runs. The bootstrap must call the actual documented Runtime API; it must not invent or duplicate that API.

### 5. Build-Level Atomicity and Publication

- A single-file build is successful only when its one complete source unit produces a valid bootstrap and matching SPB.
- A multi-file build is successful only when every required PHP source unit has a complete protected artifact and the shared per-product Runtime bundle is present and valid.
- A ZIP build is successful only when every selected PHP entry has complete coverage and all required artifacts are assembled safely; non-PHP entries are preserved according to the ZIP contract.
- The Build API must distinguish `unit_success` from `complete_build_success`.
- No final output directory/archive may be published until all required units, package signatures, manifests, path checks, and output assembly checks pass.
- On any failure, return a failed build status and diagnostics; do not present partial output as deployable.

### 6. Required Verification

Tests must prove, rather than infer, complete coverage:

1. Build fixtures containing multiple declarations and top-level statements; inspect the AST-to-IR/bytecode coverage.
2. Place an unsupported construct after otherwise supported code; verify the whole file is rejected and no deployable artifact is published.
3. Place unsupported syntax inside a function, class method, closure, conditional branch, and exception handler; verify whole-file rejection.
4. Verify generated bootstrap contains no original executable logic or source bodies.
5. Verify runtime behavior of the protected artifact against the unprotected source for all supported semantics in the fixture.
6. Verify inline HTML/output behavior is preserved without leaving behavior-bearing source in the bootstrap.
7. Verify a multi-file build fails as a whole when one required unit fails.
8. Verify a ZIP build never leaves a failed PHP entry as plaintext PHP in the output.
9. Verify no partial deployment is published after parse, link, compile, package, signature, or assembly failure.
10. Add automated static inspection tests for forbidden bootstrap content and fallback behavior.
