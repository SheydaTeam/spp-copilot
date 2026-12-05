<?php

declare(strict_types=1);

namespace Spp\NativeSodiumEvidence;

use InvalidArgumentException;

final class MaximumTranscript
{
    public const LENGTH = 2123;

    public static function build(string $keyId): string
    {
        if (strlen($keyId) !== 16) {
            throw new InvalidArgumentException('Key ID must be exactly 16 bytes.');
        }

        $types = ['META', 'CONS', 'SYMB', 'CLAS', 'FUNC', 'CODE', 'EXCP', 'IMPT', 'SMAP'];
        for ($index = 1; $index <= 22; $index++) {
            $types[] = sprintf('X%03d', $index);
        }

        $directoryOffset = 64;
        $sectionCount = 32;
        $cursor = $directoryOffset + ($sectionCount * 32);
        $entries = [];
        $digests = [];
        $mandatoryTypes = ['META', 'SYMB', 'CLAS', 'FUNC', 'CODE', 'EXCP', 'IMPT'];

        foreach ($types as $index => $type) {
            $cursor = self::alignEight($cursor);
            $entries[] = self::directoryEntry(
                $type,
                in_array($type, $mandatoryTypes, true) ? 1 : 0,
                $cursor,
                1,
            );
            $digests[] = hash('sha256', chr($index), true);
            $cursor++;
        }

        $signOffset = self::alignEight($cursor);
        $entries[] = self::directoryEntry('SIGN', 1, $signOffset, 82);
        $packageSize = $signOffset + 82;

        $header = 'SPBPKG01'
            . pack('n', 1)
            . pack('n', 0)
            . pack('N', 64)
            . pack('N', 0)
            . pack('N', $sectionCount)
            . pack('N', 32)
            . pack('J', $directoryOffset)
            . pack('J', $packageSize)
            . str_repeat("\0", 20);

        $transcript = "SPBPKG01-MANIFEST-V1\0"
            . $header
            . pack('N', $sectionCount);

        foreach ($entries as $index => $entry) {
            $transcript .= $entry;
            $transcript .= $index < count($digests)
                ? $digests[$index]
                : pack('n', 1) . $keyId;
        }

        if (strlen($header) !== 64 || strlen($transcript) !== self::LENGTH) {
            throw new \LogicException('Maximum ADR-002 transcript fixture has an invalid length.');
        }

        return $transcript;
    }

    private static function alignEight(int $offset): int
    {
        return ($offset + 7) & ~7;
    }

    private static function directoryEntry(string $type, int $flags, int $offset, int $length): string
    {
        return $type
            . pack('N', $flags)
            . pack('J', $offset)
            . pack('J', $length)
            . str_repeat("\0", 8);
    }
}
