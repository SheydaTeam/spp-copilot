<?php

declare(strict_types=1);

namespace Spp\Phase3Tests;

use PHPUnit\Framework\TestCase;

/**
 * Executable ADR contract checks; these are not Runtime implementation tests.
 */
final class KeyRotationSpecificationTest extends TestCase
{
    private const VECTOR_1_PUBLIC_KEY = 'd75a980182b10ab7d54bfed3c964073a0ee172f3daa62325af021a68f707511a';
    private const VECTOR_1_KEY_ID = 'ba97633112056b10006592a69abca9f0';
    private const VECTOR_2_PUBLIC_KEY = '3d4017c3e843895a92b70aa74d1b7ebc9c982ccf2ec4968cc0cd55f12af4660c';
    private const VECTOR_2_KEY_ID = '0b51b20df60fe775ba9a0cf71da89310';

    public function testRfc8032PublicKeyKeyIdsMatchTheSpecifiedDerivation(): void
    {
        self::assertSame(
            self::VECTOR_1_KEY_ID,
            self::deriveKeyId(self::VECTOR_1_PUBLIC_KEY),
        );
        self::assertSame(
            self::VECTOR_2_KEY_ID,
            self::deriveKeyId(self::VECTOR_2_PUBLIC_KEY),
        );
    }

    public function testCanonicalRecordOrderingUsesAscendingRawKeyIdBytes(): void
    {
        $ascending = [
            hex2bin(self::VECTOR_2_KEY_ID),
            hex2bin(self::VECTOR_1_KEY_ID),
        ];
        $descending = array_reverse($ascending);

        self::assertTrue(self::hasCanonicalKeyIdOrder($ascending));
        self::assertFalse(self::hasCanonicalKeyIdOrder($descending));
    }

    public function testRotationCompatibilityMatrixMatchesAdr004(): void
    {
        $oldKey = self::VECTOR_1_KEY_ID;
        $newKey = self::VECTOR_2_KEY_ID;
        $matrix = [
            'pre-R1' => [
                'trusted' => [$oldKey],
                'old-package' => true,
                'new-package' => false,
                'active' => $oldKey,
            ],
            'R1' => [
                'trusted' => [$oldKey, $newKey],
                'old-package' => true,
                'new-package' => true,
                'active' => $oldKey,
            ],
            'R2' => [
                'trusted' => [$oldKey, $newKey],
                'old-package' => true,
                'new-package' => true,
                'active' => $newKey,
            ],
            'post-removal' => [
                'trusted' => [$newKey],
                'old-package' => false,
                'new-package' => true,
                'active' => $newKey,
            ],
        ];

        foreach ($matrix as $release => $expectation) {
            self::assertSame(
                $expectation['old-package'],
                self::isTrustedPackageKey($oldKey, $expectation['trusted']),
                $release . ' old-key package compatibility',
            );
            self::assertSame(
                $expectation['new-package'],
                self::isTrustedPackageKey($newKey, $expectation['trusted']),
                $release . ' new-key package compatibility',
            );
            self::assertContains($expectation['active'], $expectation['trusted']);
        }

        self::assertSame($oldKey, $matrix['R1']['active']);
        self::assertSame($newKey, $matrix['R2']['active']);
    }

    private static function deriveKeyId(string $publicKeyHex): string
    {
        $publicKey = hex2bin($publicKeyHex);
        if ($publicKey === false || strlen($publicKey) !== 32) {
            throw new \InvalidArgumentException('Ed25519 public key must be 32 bytes.');
        }

        return bin2hex(substr(hash('sha256', "SPB-KEY-ID-V1\0" . $publicKey, true), 0, 16));
    }

    /**
     * @param list<string> $keyIds Raw 16-byte key IDs in serialized order.
     */
    private static function hasCanonicalKeyIdOrder(array $keyIds): bool
    {
        for ($index = 1, $count = count($keyIds); $index < $count; $index++) {
            if (strlen($keyIds[$index - 1]) !== 16
                || strlen($keyIds[$index]) !== 16
                || strcmp($keyIds[$index - 1], $keyIds[$index]) >= 0
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<string> $trustedKeyIds Hex-encoded trusted IDs.
     */
    private static function isTrustedPackageKey(string $packageKeyId, array $trustedKeyIds): bool
    {
        return in_array($packageKeyId, $trustedKeyIds, true);
    }
}
