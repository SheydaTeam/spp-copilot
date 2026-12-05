<?php

declare(strict_types=1);

namespace Spp\Tests\CustomEd25519;

use PHPUnit\Framework\TestCase;
use Spp\Crypto\Ed25519Field;
use Spp\Crypto\Ed25519PublicKeyValidator;

final class Ed25519PublicKeyValidatorTest extends TestCase
{
    public function testRfc8032PositiveVectorsAndDeterministicKeys(): void
    {
        $vectors = require dirname(__DIR__) . '/native-sodium/fixtures/public-key-vectors.php';

        foreach ($vectors['positive'] as $vector) {
            self::assertTrue(
                Ed25519PublicKeyValidator::validate(hex2bin($vector['hex'])),
                $vector['name'],
            );
        }

        $fixtures = self::loadDeterministicFixtures();
        self::assertCount(32, $fixtures['fixtures']);
        foreach ($fixtures['fixtures'] as $fixture) {
            self::assertTrue(
                Ed25519PublicKeyValidator::validate(hex2bin($fixture['public_key_hex'])),
                'Deterministic prime-order fixture ' . $fixture['index'],
            );
        }
    }

    public function testDeterministicPrimeOrderFixtureWithTrailingZeroDifferenceIsAccepted(): void
    {
        $fixture = self::loadDeterministicFixtures()['fixtures'][6];
        $seed = hash('sha256', 'SPP strict validation fixture ' . $fixture['index'], true);
        $publicKey = hex2bin($fixture['public_key_hex']);

        self::assertSame($fixture['seed_hex'], bin2hex($seed));
        self::assertSame(
            '016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f87',
            bin2hex($publicKey),
        );
        self::assertTrue(Ed25519PublicKeyValidator::validate($publicKey));
    }

    public function testMalformedIdentitySmallOrderAndOffCurveVectorsAreRejected(): void
    {
        $vectors = require dirname(__DIR__) . '/native-sodium/fixtures/public-key-vectors.php';

        foreach ([hex2bin(str_repeat('00', 31)), hex2bin(str_repeat('00', 33)), false] as $input) {
            if ($input === false) {
                continue;
            }
            self::assertFalse(Ed25519PublicKeyValidator::validate($input));
        }

        foreach ($vectors['negative'] as $vector) {
            self::assertFalse(
                Ed25519PublicKeyValidator::validate(hex2bin($vector['hex'])),
                $vector['name'],
            );
        }

        foreach ($vectors['small_order']['vectors'] as $hex) {
            self::assertFalse(Ed25519PublicKeyValidator::validate(hex2bin($hex)));
        }
    }

    public function testAll38NonCanonicalEncodingsAndNegativeZeroAreRejected(): void
    {
        $vectors = require dirname(__DIR__) . '/native-sodium/fixtures/public-key-vectors.php';

        foreach ($vectors['noncanonical_y_range']['vectors'] as $hex) {
            self::assertFalse(
                Ed25519PublicKeyValidator::validate(hex2bin($hex)),
            );
        }

        foreach ($vectors['negative'] as $vector) {
            if (str_contains($vector['name'], 'Negative-zero')) {
                self::assertFalse(Ed25519PublicKeyValidator::validate(hex2bin($vector['hex'])));
            }
        }
    }

    public function testMixedOrderVectorsAreRejected(): void
    {
        $vectors = require dirname(__DIR__) . '/native-sodium/fixtures/public-key-vectors.php';

        foreach ($vectors['mixed_order']['vectors'] as $hex) {
            self::assertFalse(
                Ed25519PublicKeyValidator::validate(hex2bin($hex)),
            );
        }

        $upstream = $vectors['upstream_subgroup_regression'];
        self::assertFalse(
            Ed25519PublicKeyValidator::validate(hex2bin($upstream['hex'])),
        );
    }

    public function testDeterministicRandom32ByteInputsNeverThrow(): void
    {
        $state = 0x53505031;
        for ($index = 0; $index < 1000; $index++) {
            $input = str_repeat("\0", 32);
            for ($byteIndex = 0; $byteIndex < 32; $byteIndex++) {
                $state = (1103515245 * $state + 12345) & 0x7fffffff;
                $input[$byteIndex] = chr(($state >> 16) & 0xff);
            }
            self::assertIsBool(Ed25519PublicKeyValidator::validate($input));
        }
    }

    public function testFieldArithmeticMatchesArbitraryPrecisionReferenceCases(): void
    {
        $cases = [
            ['01', '01', '02', '00', '01'],
            ['02', '03', '05', 'ecffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff7f', '06'],
        ];
        foreach ($cases as [$aHex, $bHex, $addHex, $subHex, $mulHex]) {
            $a = hex2bin(str_pad($aHex, 64, '0', STR_PAD_RIGHT));
            $b = hex2bin(str_pad($bHex, 64, '0', STR_PAD_RIGHT));
            self::assertSame(
                str_pad($addHex, 64, '0', STR_PAD_RIGHT),
                bin2hex(Ed25519Field::add($a, $b)),
            );
            self::assertSame(
                str_pad($subHex, 64, '0', STR_PAD_RIGHT),
                bin2hex(Ed25519Field::subtract($a, $b)),
            );
            self::assertSame(
                str_pad($mulHex, 64, '0', STR_PAD_RIGHT),
                bin2hex(Ed25519Field::multiply($a, $b)),
            );
        }
    }

    public function testFieldSubtractionPreservesThirtyTwoByteEncodingWhenTopByteIsZero(): void
    {
        $left = hex2bin('e9fccf7c5bcb450500adcae97bd13a231b0f0212055f8b790629c41fc7b53600');
        $right = hex2bin('c16c3dac3052993961dbd6d53c0d245ad9503bf3237d3c7ed50f9bf93fad6a7f');

        $difference = Ed25519Field::subtract($left, $right);

        self::assertSame(32, strlen($difference));
        self::assertSame(
            '159092d02a79accb9ed1f3133fc416c941bec61ee1e14efb301929268708cc00',
            bin2hex($difference),
        );
    }

    public function testFieldByteSerializationAndDeserializationPreserveFixedWidth(): void
    {
        $serialized = hex2bin('ecffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff7f');
        $fieldValue = Ed25519Field::fromBytes($serialized);

        self::assertSame($serialized, $fieldValue);
        self::assertTrue(Ed25519Field::isCanonical($fieldValue));
        self::assertSame($serialized, Ed25519Field::toBytes($fieldValue));

        $encodedSignBit = $serialized;
        $encodedSignBit[31] = chr(ord($encodedSignBit[31]) | 0x80);
        self::assertSame(
            $serialized,
            Ed25519Field::toBytes(Ed25519Field::fromBytes($encodedSignBit)),
        );
    }

    public function testWrongLengthsNeverThrow(): void
    {
        foreach ([0, 1, 31, 33, 64, 65] as $length) {
            self::assertFalse(Ed25519PublicKeyValidator::validate(str_repeat("\0", $length)));
        }
    }

    /**
     * @return array{seed_derivation: string, fixtures: list<array{index: int, seed_hex: string, public_key_hex: string}>}
     */
    private static function loadDeterministicFixtures(): array
    {
        $fixtures = json_decode(
            file_get_contents(__DIR__ . '/fixtures/deterministic-public-keys.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        self::assertIsArray($fixtures);

        return $fixtures;
    }
}
