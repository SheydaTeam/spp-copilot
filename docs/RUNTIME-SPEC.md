# Sheyda PHP Protector --- Runtime Specification

**Status:** Revised MVP draft\
**Runtime target:** PHP 8.0--8.5\
**Required architecture:** 64-bit PHP; `PHP_INT_SIZE MUST equal 8.`\
**Implementation:** PHP Runtime/VM with mandatory native PHP Sodium\
**Licensing:** Not part of this runtime; راست‌چین integration remains
external

## 1. Purpose

The SPP Runtime loads and executes signed SPB bytecode packages on
customer WordPress hosting. The Runtime and VM are implemented in PHP,
but protected execution requires the native PHP `sodium` extension. SPP
does not require a proprietary extension, binary loader, Composer, or
shell access.

The runtime protects code by executing bytecode rather than distributed
original PHP source. It is not a sandbox and cannot prevent a host
administrator from patching or instrumenting the runtime.

## 2. Compatibility contract

-   Minimum supported PHP: 8.0.
-   Maximum supported PHP: 8.5.
-   `PHP_INT_SIZE MUST equal 8.` 32-bit PHP environments are unsupported.
-   This policy applies to the custom cryptographic component wherever it
    executes and to every future customer Runtime that includes it.
-   CI must run the full runtime suite on PHP 8.0, 8.1, 8.2, 8.3, 8.4,
    and 8.5, all on 64-bit environments.
-   Runtime source must parse and execute on PHP 8.0.
-   The native PHP `sodium` extension is mandatory in the actual SAPI
    executing protected products. It may be compiled into PHP or loaded
    as a shared extension.
-   No SPP-specific or proprietary extension is required; the standard
    PHP Sodium extension is required.
-   No Composer or shell is required on customer hosting.
-   Protected execution fails closed if Native Sodium is absent, its
    required APIs/constants are unavailable, its functions are not native
    to extension `sodium`, or linked libsodium is below 1.0.18.
-   No Pure-PHP, WordPress compatibility, OpenSSL, FFI, or other
    cryptographic fallback is permitted.

## Scalar typing compatibility

The Runtime must not assume that protected source files use `declare(strict_types=1)`.

- The absence of the declaration represents PHP's default weak scalar typing mode.
- The package/module execution context must retain the source unit's typing mode and, critically, the effective mode of each call site.
- VM-to-VM and VM-to-native calls must apply the caller's effective scalar typing mode in accordance with PHP semantics.
- The callee's own source-file declaration must not silently determine the caller's argument coercion behavior.
- Runtime/bootstrap code's own `strict_types` declaration, if any, must not change the semantics of protected user code.
- Unsupported boundary cases must fail explicitly before an incorrect result is returned; they must not be silently coerced under a different mode.
- Runtime tests must compare weak and strict scalar parameter/return behavior against native PHP on PHP 8.0–8.5.

## 3. Runtime package structure

Suggested shipped structure:

``` text
sheyda-protector/
  Bootstrap.php
  Loader.php
  Runtime.php
  Package/
    Reader.php
    Validator.php
    Manifest.php
    Section.php
  Crypto/
    NativeSodiumPreflight.php
    Ed25519Verifier.php
    Sha256.php
  VM/
    VirtualMachine.php
    ExecutionContext.php
    CallFrame.php
    OperandStack.php
    Opcode.php
    InstructionDecoder.php
    ExceptionDispatcher.php
  Bridge/
    NativeCallDispatcher.php
    SymbolResolver.php
    CallableAdapter.php
    WordPressAdapter.php
  Diagnostics/
    RuntimeException.php
    ErrorMapper.php
```

No `Licensing/`, `LicenseClient`, `LeaseStore`, activation endpoint, or
license state is part of SPP Runtime.

## 4. Bootstrap and loading

Before loading a protected SPB package, validating a trust ring, performing
custom Ed25519 public-key validation, verifying a detached signature, or
executing protected bytecode, a future Runtime MUST check
`PHP_INT_SIZE === 8`. This architecture preflight must run in the actual SAPI
executing the protected product. On failure it must stop before any of those
operations and report the stable diagnostic proposed in Section 11:
`SPP-RT-PLATFORM-64BIT-REQUIRED`. This diagnostic is proposed, not an
already-registered identifier. Do not implement this preflight in the current
work.

The bootstrap must: 1. load runtime classes using a deterministic local
mechanism; 2. register protected package entry points; 3. resolve
package paths only from trusted product configuration; 4. reject path
traversal and unexpected symlinks where relevant; 5. initialize
request-scoped runtime state; 6. avoid executing package instructions
before verification completes.

Runtime initialization must be idempotent within a PHP request.

## 5. Package verification pipeline

Required order:

1. Check `PHP_INT_SIZE === 8` in the actual execution SAPI. Stop with the
   proposed architecture diagnostic before loading a package if the check
   fails.
2. Run the mandatory Native Sodium preflight before package verification.
3. Read the bounded header.
4. Validate magic, format version, header length, and flags.
5. Validate section-directory bounds and section count.
6. Validate package metadata using bounded parsing.
7. Validate all package structure, including zero padding, before any
   bytecode execution.
8. Calculate section digests.
9. Validate the selected trust-ring key using the Native Sodium
   public-key validation path required by ADR-004.
10. Verify the Ed25519 signature using the direct native PHP call
   `sodium_crypto_sign_verify_detached($signature, $message, $publicKey)`.
11. Validate section structure, symbol indexes, instruction boundaries,
    and branch targets.
12. Create the execution context and run the selected entry point.

Never execute partially verified bytecode. Never trust unverified
metadata to allocate unbounded memory or choose arbitrary files.

## 6. Cryptography

The runtime verifies package authenticity with Ed25519 and content
digests with SHA-256. Native PHP Sodium is the only permitted Runtime
verification backend. Call:

```php
sodium_crypto_sign_verify_detached($signature, $message, $publicKey)
```

with signature, exact message, and raw public key in that order. Apply the
same native verification API to package signatures, Runtime release
manifests, release-key transitions, offline recovery authorization, and
offline Runtime updates. Do not wrap provider selection behind a
multi-backend interface.

The mandatory preflight must check `extension_loaded('sodium')`, required
native functions and their `ReflectionFunction` extension origin, key and
signature size constants (32 and 64 bytes), and
`SODIUM_LIBRARY_VERSION >= 1.0.18`. It must also run the specified native
known-answer self-test. A `function_exists()` check alone is not sufficient.
The preflight runs in the actual website SAPI before signature verification
or bytecode execution. The standard diagnostic is
`SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED`.

PHP's `sodium_crypto_sign_verify_detached()` does not by itself prove that
a trust-ring key satisfies ADR-004's strict encoding and prime-order subgroup
requirements. Before a trust key is admitted or used, call the native
`sodium_crypto_sign_ed25519_pk_to_curve25519($publicKey)` validation path,
discard its conversion output, and reject on failure. This is permitted only
with libsodium >=1.0.18. The earlier 1.0.16 subgroup helper did not
distinguish the identity from an order-2 result. The conversion API does not
call an explicit canonical-encoding predicate, so every ADR-004 and boundary
vector must pass on the actual Native PHP path before acceptance. Do not add a
custom point decoder or infer key validity from a successful signature.

This conversion route remains an unverified candidate, not an accepted
production implementation: the PHP extension does not expose
`sodium_crypto_core_ed25519_is_valid_point()`, and the Native Sodium
PHP 8.0-8.5 workflow and actual customer-SAPI matrix have not run. Local
PHP 8.5 CLI vector results do not prove PHP-FPM, Apache, or WordPress
interoperability. Phase 3 remains blocked until the strict contract is
independently evidenced and the ADRs are explicitly approved.

Native Sodium may be compiled into PHP or loaded as a shared extension. A
hosting provider may omit or disable it; in that case SPP must fail closed
with a controlled diagnostic rather than an undefined-function fatal or an
alternate implementation. The runtime environment requirement and source
evidence are detailed in ADR-003.

Encryption is disabled for MVP. Since the runtime executes locally, any key
available to it can potentially be recovered by a sufficiently capable
host administrator. Do not ship a universal secret and claim strong
confidentiality. Do not implement or enable AES-256-GCM unless a separate
key-management decision explicitly approves a defensible provisioning model.

## 7. Virtual Machine

### 7.1 Execution model

-   Each execution uses an isolated request-scoped `ExecutionContext`.
-   Each function invocation creates a `CallFrame`.
-   Operand stack and local-variable storage are bounded.
-   VM instructions are decoded and validated before dispatch.
-   The VM must not use `eval()`, `assert()` with executable strings, or
    generated PHP source as its execution engine.
-   Native PHP interactions are dispatched only through `IMPT`
    descriptors and the bridge.

### 7.2 Required limits

Define configurable hard limits for: - maximum package size; - maximum
section size and count; - maximum instruction count per package and per
execution; - maximum operand-stack depth; - maximum call-frame depth; -
maximum recursion depth; - maximum array/object allocations attributable
to VM operations; - maximum constant/string size; - maximum execution
steps per entry point.

Limits must fail deterministically and must not be silently disabled in
production.

### 7.3 PHP value semantics

The VM must explicitly define: - null, boolean, integer, float, and
string representation; - array key coercion and ordering; - comparison
and arithmetic behavior; - truthiness; - argument/default handling; -
exception propagation; - object identity and property access; - type
checking and coercion rules.

PHP behavior must not be approximated casually. Where exact
compatibility is not implemented, the compiler must reject the
construct.

## 8. Native PHP bridge

The bridge allows protected code to interact with PHP and WordPress
without attempting to virtualize the host application.

Required capabilities for MVP: - approved function calls; - class
construction and method calls; - property access under declared
policy; - constants; - callable adaptation; - exception translation.

The bridge must: - resolve only declared imports; - preserve argument
count and ordering; - preserve return values; - propagate supported
Throwable types; - avoid arbitrary dynamic invocation based on untrusted
strings; - expose a deterministic diagnostic when a symbol is
unavailable.

## 9. WordPress callback behavior

This is a critical compatibility area.

Implement and test: - registration through `add_action()` and
`add_filter()`; - accepted argument counts; - callback argument
forwarding; - filter return-value propagation; - callback identity
stability; - successful removal through `remove_action()` and
`remove_filter()`; - closures and supported callable forms; - callback
lifecycle and reference cleanup at request end.

A wrapper that can register but cannot later be removed is not
compatible enough for production.

## 10. PHP version matrix

Every release candidate must run automated tests on:

  PHP version   Status
  ------------- ----------
  8.0           Required
  8.1           Required
  8.2           Required
  8.3           Required
  8.4           Required
  8.5           Required

Tests must include package loading, signature verification, all
implemented opcodes, exceptions, bridge calls, callback identity, and
representative WordPress integrations.

If a specific PHP minor version is temporarily unsupported, the product
metadata and documentation must say so explicitly. Do not advertise
8.0--8.5 until all six versions pass.

For each version, Native Sodium compatibility evidence is independently
required: extension loaded in the actual target SAPI, native API origins,
libsodium version >=1.0.18, detached verification vectors, ADR-004 strict
public-key vectors, and exact Runtime call-path tests. See
`architecture/ADR/ADR-003-ED25519-PROVIDER.md`.

## 11. Diagnostics

Diagnostics may include: - SPP runtime version; - SPB format version; -
package ID and product ID; - compiler build ID; - active PHP version; -
stable error code; - protected source location when source maps are
enabled.

Diagnostics must not disclose original source code, private keys,
encryption keys, decrypted payloads, or sensitive customer data.
`SPP-RT-PLATFORM-64BIT-REQUIRED` is proposed for a future architecture
preflight; it is not currently registered or implemented. The preflight must
run before protected package loading, trust-ring validation, custom Ed25519
public-key validation, detached signature verification, or bytecode execution.

## 12. Caching and memory

-   Cache only verified metadata or decoded structures with explicit
    versioning.
-   Cache invalidation must be deterministic.
-   Do not write decrypted payloads to persistent disk by default.
-   PHP cannot guarantee secure memory erasure; clear temporary buffers
    where practical without claiming forensic erasure.
-   Keep caches bounded and avoid global mutable VM state across
    requests.

## 13. Error handling

  Condition                       Required behavior
  ------------------------------- ---------------------------------------
  Invalid signature/digest        Reject package
  Malformed SPB                   Reject before execution
  Unsupported opcode              Reject package
  PHP version mismatch            Clear compatibility error
  Missing/invalid Native Sodium   Fail closed before package verification or
                                  bytecode execution; report
                                  SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED
  Missing native symbol           Deterministic bridge exception
  VM resource limit exceeded      Stop execution with stable error
  Unsupported language semantic   Build-time rejection preferred

License validation is not a runtime responsibility. If the product
requires a راست‌چین check, that check is performed by the product's
official integration outside the SPP VM and according to راست‌چین's own
documented API/SDK.

## 14. Runtime acceptance criteria

-   Runtime executes on PHP 8.0--8.5.
-   Runtime executes only when `PHP_INT_SIZE === 8`; 32-bit PHP is
    unsupported.
-   Native PHP Sodium is available and passes its preflight in the actual
    product SAPI on PHP 8.0--8.5.
-   No proprietary extension or binary loader is required.
-   No Composer or shell is required on the customer server.
-   SPB signature and bounds are verified before execution.
-   No `eval()`-based execution exists.
-   All implemented instructions have unit tests.
-   Native bridge and WordPress callback tests pass.
-   Runtime does not contain license activation, lease, or offline grace
    logic.
-   Failure paths are deterministic and do not leak protected source.
