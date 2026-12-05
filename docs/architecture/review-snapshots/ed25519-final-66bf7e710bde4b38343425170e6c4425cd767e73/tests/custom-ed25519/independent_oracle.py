#!/usr/bin/env python3
"""Arbitrary-precision affine Ed25519 reference for validator diagnostics."""

import argparse
import hashlib
import json
import random
import subprocess
from pathlib import Path


P = 2**255 - 19
D = (-121665 * pow(121666, -1, P)) % P
L = 2**252 + 27742317777372353535851937790883648493
IDENTITY = (0, 1)
FAILING_KEY = "016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f87"
BASE_POINT = "5866666666666666666666666666666666666666666666666666666666666666"


def decode(encoded):
    if len(encoded) != 32:
        raise ValueError("encoding must be exactly 32 bytes")
    y = int.from_bytes(encoded, "little") & ((1 << 255) - 1)
    sign = encoded[31] >> 7
    if y >= P:
        raise ValueError("non-canonical y")

    y_squared = y * y % P
    x_squared = (y_squared - 1) * pow((D * y_squared + 1) % P, -1, P) % P
    x = pow(x_squared, (P + 3) // 8, P)
    sqrt_minus_one = pow(2, (P - 1) // 4, P)
    if x * x % P != x_squared:
        x = x * sqrt_minus_one % P
    if x * x % P != x_squared:
        raise ValueError("point does not decode")
    if x & 1 != sign:
        x = (-x) % P
    if x == 0 and sign:
        raise ValueError("negative-zero encoding")

    point = (x, y)
    if (-x * x + y * y - 1 - D * x * x * y * y) % P:
        raise ValueError("point is not on the curve")
    if encode(point) != encoded:
        raise ValueError("encoding does not round-trip")
    return point


def encode(point):
    x, y = point
    result = bytearray(y.to_bytes(32, "little"))
    result[31] |= (x & 1) << 7
    return bytes(result)


def add(left, right):
    x1, y1 = left
    x2, y2 = right
    product = D * x1 * x2 * y1 * y2 % P
    x = (x1 * y2 + y1 * x2) * pow((1 + product) % P, -1, P) % P
    y = (y1 * y2 + x1 * x2) * pow((1 - product) % P, -1, P) % P
    return x, y


def multiply(scalar, point):
    result = IDENTITY
    addend = point
    while scalar:
        if scalar & 1:
            result = add(result, addend)
        addend = add(addend, addend)
        scalar >>= 1
    return result


def show(label, point):
    x, y = point
    print(f"{label}: x={x.to_bytes(32, 'little').hex()}")
    print(f"{label}: y={y.to_bytes(32, 'little').hex()}")


def compare_production(label, encoded, point, scalar, php_binary):
    root = Path(__file__).resolve().parents[2]
    trace_path = Path(__file__).with_name("scalar-trace.php")
    scalar_hex = scalar.to_bytes(32, "little").hex()
    result = subprocess.run(
        [php_binary, str(trace_path), encoded.hex(), scalar_hex],
        cwd=root,
        check=True,
        capture_output=True,
        text=True,
    )
    trace = json.loads(result.stdout)
    expected = IDENTITY
    index = 0
    for bit in range(252, -1, -1):
        expected = add(expected, expected)
        record = trace[index]
        index += 1
        if (
            record["bit"] != bit
            or record["stage"] != "double"
            or record["x"] != expected[0].to_bytes(32, "little").hex()
            or record["y"] != expected[1].to_bytes(32, "little").hex()
        ):
            raise AssertionError(f"{label}: production divergence at bit {bit} doubling")
        if (scalar >> bit) & 1:
            expected = add(expected, point)
            record = trace[index]
            index += 1
            if (
                record["bit"] != bit
                or record["stage"] != "add"
                or record["x"] != expected[0].to_bytes(32, "little").hex()
                or record["y"] != expected[1].to_bytes(32, "little").hex()
            ):
                raise AssertionError(f"{label}: production divergence at bit {bit} addition")
    if index != len(trace):
        raise AssertionError(f"{label}: production trace contains unexpected operations")
    print(f"{label}: production trace matches affine oracle for {index} states")


def compare_field_arithmetic(php_binary):
    cases = []

    def add_case(left, right, invert=False, exponent=None):
        cases.append({
            "left": left.to_bytes(32, "little").hex(),
            "right": right.to_bytes(32, "little").hex(),
            "invert": invert and left % P != 0,
            "exponent": None if exponent is None else f"{exponent:064x}",
        })

    edge_values = [0, 1, P - 1, P, P + 1, 2**255 - 2, 2**255 - 1]
    for index, left in enumerate(edge_values):
        for right in edge_values[index:]:
            add_case(left, right, invert=left not in (0, P), exponent=index)
    for byte_boundary in range(1, 32):
        edge = 2 ** (8 * byte_boundary) - 1
        add_case(edge, edge + 1, invert=byte_boundary in (1, 15, 31))
        add_case(edge, 1)

    random_source = random.Random(0x535050)
    for index in range(100):
        left = random_source.randrange(P)
        right = random_source.randrange(P)
        add_case(
            left,
            right,
            invert=index in (0, 25, 50, 75),
            exponent=(index * 7919) % (2**255) if index in (0, 1, 2, 99) else None,
        )

    root = Path(__file__).resolve().parents[2]
    trace_path = Path(__file__).with_name("field-trace.php")
    result = subprocess.run(
        [php_binary, str(trace_path)],
        cwd=root,
        input=json.dumps(cases),
        check=True,
        capture_output=True,
        text=True,
    )
    actual = json.loads(result.stdout)
    if len(actual) != len(cases):
        raise AssertionError("field harness returned the wrong number of cases")

    operations = ("add", "subtract", "multiply", "square")
    for index, (case, output) in enumerate(zip(cases, actual)):
        left = int.from_bytes(bytes.fromhex(case["left"]), "little") % P
        right = int.from_bytes(bytes.fromhex(case["right"]), "little") % P
        expected = {
            "add": (left + right) % P,
            "subtract": (left - right) % P,
            "multiply": (left * right) % P,
            "square": left * left % P,
        }
        if case["invert"]:
            expected["invert"] = pow(left, -1, P)
        if case["exponent"] is not None:
            expected["pow"] = pow(left, int(case["exponent"], 16), P)
        for operation in operations + ("invert", "pow"):
            if operation in expected:
                encoded = expected[operation].to_bytes(32, "little").hex()
                if output.get(operation) != encoded:
                    raise AssertionError(
                        f"field {operation} diverged in case {index}: "
                        f"expected {encoded}, got {output.get(operation)}"
                    )

    print(f"field arithmetic: {len(cases)} independent boundary/random cases matched")


def load_oracle_fixtures(php_binary):
    root = Path(__file__).resolve().parents[2]
    fixture_path = Path(__file__).with_name("oracle-fixtures.php")
    result = subprocess.run(
        [php_binary, str(fixture_path)],
        cwd=root,
        check=True,
        capture_output=True,
        text=True,
    )
    return json.loads(result.stdout)


def verify_deterministic_fixtures(fixtures):
    for fixture in fixtures:
        index = fixture["index"]
        expected_seed = hashlib.sha256(
            f"SPP strict validation fixture {index}".encode("utf-8")
        ).hexdigest()
        if fixture["seed_hex"] != expected_seed:
            raise AssertionError(f"deterministic fixture {index}: seed derivation mismatch")
        encoded = bytes.fromhex(fixture["public_key_hex"])
        point = decode(encoded)
        subgroup = multiply(L, point) == IDENTITY
        if point == IDENTITY or not subgroup:
            raise AssertionError(f"deterministic fixture {index}: not a prime-order point")
        print(
            f"deterministic fixture {index}: bytes=32 canonical=yes curve=yes "
            "identity=no [L]P=identity=yes prime-order-point=yes"
        )


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument(
        "--key",
        action="append",
        help="additional compressed key to classify (hex)",
    )
    parser.add_argument(
        "--compare-production",
        action="store_true",
        help="compare every [L]P double/add result with the PHP implementation",
    )
    parser.add_argument(
        "--compare-field",
        action="store_true",
        help="compare PHP field arithmetic with Python arbitrary-precision integers",
    )
    parser.add_argument(
        "--all-fixtures",
        action="store_true",
        help="classify all deterministic, RFC, and mixed-order fixtures independently",
    )
    parser.add_argument(
        "--php",
        default="php",
        help="PHP executable used by the production comparison harness",
    )
    args = parser.parse_args()

    if args.compare_field:
        compare_field_arithmetic(args.php)

    fixture_data = load_oracle_fixtures(args.php) if args.all_fixtures else None
    if fixture_data is not None:
        verify_deterministic_fixtures(fixture_data["deterministic"])

    candidates = [("failing fixture", FAILING_KEY)]
    candidates.extend((f"provided key {i}", key) for i, key in enumerate(args.key or [], 1))
    if fixture_data is not None:
        candidates.extend(
            (vector["name"], vector["hex"])
            for vector in fixture_data["positive"]
        )
        candidates.extend(
            (f"mixed-order fixture {index}", key)
            for index, key in enumerate(fixture_data["mixed_order"], 1)
        )

    for label, key_hex in candidates:
        encoded = bytes.fromhex(key_hex)
        point = decode(encoded)
        subgroup = multiply(L, point) == IDENTITY
        prime_order_point = point != IDENTITY and subgroup
        if fixture_data is not None and label.startswith("mixed-order fixture") and prime_order_point:
            raise AssertionError(f"{label}: expected a non-prime-order point")
        if fixture_data is not None and label in {
            vector["name"] for vector in fixture_data["positive"]
        } and not prime_order_point:
            raise AssertionError(f"{label}: expected a non-identity prime-order point")
        print(
            f"{label}: bytes={len(encoded)} canonical=yes curve=yes "
            f"identity={point == IDENTITY} [L]P=identity={subgroup} "
            f"prime-order-point={prime_order_point}"
        )
        print(f"{label}: encoded={encoded.hex()}")
        show(label, point)
        if args.compare_production:
            compare_production(label, encoded, point, L, args.php)

    base = decode(bytes.fromhex(BASE_POINT))
    print(f"base point encoding={BASE_POINT}")
    show("base point", base)
    if args.compare_production:
        compare_production("base point", bytes.fromhex(BASE_POINT), base, L, args.php)
    for label, scalar in (
        ("[0]B", 0),
        ("[1]B", 1),
        ("[2]B", 2),
        ("[3]B", 3),
        ("[8]B", 8),
        ("[L-1]B", L - 1),
        ("[L]B", L),
        ("[L+1]B", L + 1),
    ):
        show(label, multiply(scalar, base))


if __name__ == "__main__":
    main()
