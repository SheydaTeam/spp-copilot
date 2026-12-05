# Custom Ed25519 Public-Key Validator Design

**Status:** Proposed implementation design

This design records the arithmetic contract for a standalone PHP public-key
validator. It does not authorize Runtime implementation, package handling,
Phase 3, encryption, signing, or signature verification.

## Scope

The component accepts exactly 32 raw bytes and returns whether the bytes encode
a canonical non-identity point in the prime subgroup of Ed25519. It has no
secret state and performs no private-key or signing operations.

Detached signatures continue to use Native PHP Sodium.

## Platform contract

The current implementation returns `false` unless
`PHP_INT_SIZE === 8`. Project requirements specify PHP 8.0-8.5 but do not
state a 32-bit or 64-bit architecture requirement. The custom arithmetic
uses byte values rather than wide limbs: the largest schoolbook coefficient
is `32 * 255^2 = 2,080,800`, and the corresponding carry is below 8,200.
Other byte sums and shifts are smaller. These bounds fit a signed 32-bit
integer, so source inspection has not identified a mathematical dependency
on signed 64-bit arithmetic. However, the existing guard rejects 32-bit PHP
and no 32-bit runtime was available to test it. Do not remove the guard or
declare a new architecture requirement without maintainer approval.

The public method must not throw an input-dependent exception.

No GMP, BCMath, FFI, custom extension, floating point, or Native Sodium
conversion API is used.

## Field representation

The implementation uses exactly 32-byte little-endian field elements. The
prime is `p = 2^255 - 19`; the most-significant encoded bit is outside the
255-bit field value and is zeroed during field decoding.

The implementation intentionally does not expose a fixed-limb representation.
Base-256 schoolbook operations use at most 32 input bytes and 64 raw result
bytes. Intermediate byte coefficients remain within signed 32-bit PHP
integers:

- A raw coefficient sums at most 32 byte products.
- `32 * 255^2 = 2,080,800`.
- Carry propagation stays in the 8-bit byte range.

This representation avoids platform-dependent limb construction and uses no
GMP or BCMath. Intermediate arithmetic bounds fit signed 32-bit values, but
the current public API guard still restricts execution to 64-bit PHP pending
the architecture decision above.

## Modular reduction

Canonical field values are maintained below `p`.

Field addition adds two 32-byte values with carry, then subtracts `p` once
if the 256-bit sum reaches `p`.

Field subtraction compares little-endian values and borrows from `p` when
the left value is smaller. The underflow branch must restore the fixed
32-byte little-endian width after variable-width carry addition; trimming a
high zero byte changes the field representation and is not permitted.

Multiplication uses schoolbook byte multiplication to produce a 64-byte raw
value. Reduction uses `2^255 = 19 mod p`:

1. Split `x = low255 + high*2^255`.
2. Replace `x` with `low255 + 19*high`.
3. Repeat while the high portion remains.
4. Subtract `p` while the result remains at least `p`.

The reduction loop is bounded by the 64-byte input size and four final
correction iterations. An earlier implementation returned a variable-width result from subtraction
underflow. A high zero byte was trimmed, and subsequent field operations
treated the malformed value as zero. The underflow result is now right-padded
to 32 bytes. The focused regression and the independent field/scalar oracle
are recorded in
`CUSTOM-ED25519-SCALAR-MULTIPLICATION-INVESTIGATION.md`.

Squaring uses multiplication. Inversion uses Fermat exponentiation:
`a^(p-2) mod p`, implemented as bounded binary exponentiation from the
most-significant bit, using only modular multiply/square operations. There is
no `pow()` for modular exponentiation and no variable-size input.

## Compressed-point decoding

The input is rejected unless `strlen($key) === 32`.

The little-endian 32-byte integer is split:

- `y = lower 255 bits`
- `sign = most-significant bit`

Canonicality is exact: `y < p`. There is no modular reduction.

Let:

- `u = y^2 - 1 mod p`
- `v = d*y^2 + 1 mod p`
- `d = -121665/121666 mod p`

For `p % 8 == 5`, compute:

`x = u*v^3*(u*v^7)^((p-5)/8) mod p`.

Candidate recovery validates both RFC conditions:

- If `v*x^2 == u mod p`, the candidate is retained.
- Otherwise, if `v*x^2 == -u mod p`, multiply x by `sqrt(-1)` and verify
  the first condition.
- Otherwise, reject.

The sign bit is applied in the sense of RFC 8032: the x root whose parity
matches the sign bit is chosen. If x is zero and sign is set, reject.
If x parity differs from the sign bit, negate x modulo p.

After root selection, canonical round-trip encoding is generated from the
decoded y and selected x sign and compared byte-for-byte with the input.

The point is checked against `-x^2+y^2=1+d*x^2*y^2 mod p`.

## Point representation

Affine coordinates are not used for scalar-multiplication state. The
implementation uses extended coordinates:

`P = (X, Y, Z, T)`, with `x=X/Z`, `y=Y/Z`, and `T=X*Y/Z`.

Identity:

`(0, 1, 1, 0)`.

Complete addition formulas for `-x^2+y^2=1+d*x^2*y^2`:

```text
A = (Y1-X1)*(Y2-X2)
B = (Y1+X1)*(Y2+X2)
C = 2*d*T1*T2
D = 2*Z1*Z2
E = B-A
F = D-C
G = D+C
H = B+A
X3 = E*F
Y3 = G*H
Z3 = F*G
T3 = E*H
```

Doubling uses the same complete addition with `P2=P1`. This avoids separate
branching for identity/double operations.

Projective equality is tested exactly:

- X1*Z2 == X2*Z1
- Y1*Z2 == Y2*Z1
- Z coordinates are non-zero

## Scalar multiplication

Scalar multiplication uses fixed 253-bit unsigned binary double-and-add. No
secret scalar is involved; subgroup validation uses the exact public constant
`L` and does not reduce the scalar modulo `L`.

`L = 2^252 + 27742317777372353535851937790883648493`.

The scalar is represented as 32 little-endian bytes. The loop processes bit
indices 252 through 0, least-significant bit within each byte first when
addressed by `parseScalarByteBit()`. No attacker-controlled scalar length is
accepted. The exact little-endian bytes for `L` are
`edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010`.

The result of `[L]P` is tested against the identity representation.

## Acceptance rule

For public input, accept only if:

1. Input length is exactly 32.
2. `PHP_INT_SIZE === 8` under the current implementation guard.
3. y is canonical and less than p.
4. Point decoding succeeds.
5. Sign bit and round-trip encoding match exactly.
6. Point lies on the curve.
7. P is not identity.
8. `[L]P` is identity.

Because the Ed25519 group has order `8L` and `L` is prime, a non-identity
point satisfying `[L]P=identity` belongs to the prime-order subgroup.

Identity, torsion, and mixed-order points are rejected. Malformed input
returns false and never enters Native Sodium for trust decision purposes.

## Complexity and limits

- Decode: constant number of 255-bit field exponentiation operations.
- Subgroup: exactly 253 point doubles/additions.
- One validation has bounded loop and allocation counts.
- No caches or persistent state are required.
- 32-bit PHP currently fails closed because of the explicit architecture
  guard; whether the project intends to support 32-bit PHP is unresolved.

## Implementation invariant

Internal field operations must remain canonical. Any arithmetic invariant
failure, unsupported architecture, invalid limb length, or unexpected
non-canonical result causes false to be returned.

## Verification status

The regression suite compares field operations with Python arbitrary-precision
integers across 190 boundary and deterministic-random cases. An independent
affine Edwards oracle compares every double/add state for `[L]P` on the
failing deterministic fixture and standard base point. Base-point scalar
vectors cover 0, 1, 2, 3, 8, `L-1`, `L`, and `L+1`; the custom validator suite
also covers the stored RFC, malformed, small-order, mixed-order, and
non-canonical vectors.

The custom suite and independent field/scalar oracle passed locally on
PHP 8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28, and 8.5.13 CLI, all Linux
x86_64 with `PHP_INT_SIZE=8`. The GitHub Actions compatibility workflow is
not present on remote `main`; dispatch returned HTTP 404. No 32-bit runtime
was tested. These results are executable correctness checks, not a formal
proof or independent cryptographic audit.
The component remains isolated and is not approved for Runtime or trust-ring
integration. See
`CUSTOM-ED25519-INDEPENDENT-REVIEW-PACKAGE.md` for exact matrix, benchmark,
source-digest, and reviewer-checklist details.
