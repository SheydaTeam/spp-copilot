<?php

declare(strict_types=1);

namespace Spp\Package;

final class CompilerBuildManifest
{
    public static function validate(string $bytes): void
    {
        if (strlen($bytes) < 16 || strlen($bytes) > 65536) {
            throw new InvalidSpbException('SPP-META-CBM-SIZE', 'Compiler Build Manifest size is invalid.');
        }
        if (substr($bytes, 0, 8) !== "SPPCBM1\x00") {
            throw new InvalidSpbException('SPP-META-CBM-MAGIC', 'Invalid Compiler Build Manifest magic.');
        }
        if (self::u16($bytes, 8) !== 1 || self::u16($bytes, 10) !== 0) {
            throw new InvalidSpbException('SPP-META-CBM-VERSION', 'Unsupported Compiler Build Manifest version.');
        }
        if (self::u16($bytes, 12) !== 5) {
            throw new InvalidSpbException('SPP-META-CBM-FIELDS', 'Compiler Build Manifest must contain five fields.');
        }
        if (self::u16($bytes, 14) !== 0) {
            throw new InvalidSpbException('SPP-META-CBM-RESERVED', 'Compiler Build Manifest reserved field must be zero.');
        }

        $offset = 16;
        $seen = [];
        $previousField = 0;
        for ($index = 0; $index < 5; $index++) {
            if ($offset + 6 > strlen($bytes)) {
                throw new InvalidSpbException('SPP-META-CBM-TRUNCATED', 'Compiler Build Manifest record is truncated.');
            }
            $field = self::u16($bytes, $offset);
            $length = self::u32($bytes, $offset + 2);
            $offset += 6;
            if ($field !== $index + 1 || isset($seen[$field])) {
                throw new InvalidSpbException('SPP-META-CBM-FIELDS', 'Compiler Build Manifest fields are invalid or out of order.');
            }
            if ($field <= $previousField) {
                throw new InvalidSpbException('SPP-META-CBM-FIELDS', 'Compiler Build Manifest fields are not sorted.');
            }
            if ($length > 65536 || $offset + $length > strlen($bytes)) {
                throw new InvalidSpbException('SPP-META-CBM-RANGE', 'Compiler Build Manifest record range is invalid.');
            }
            $seen[$field] = true;
            $previousField = $field;
            $offset += $length;
        }
        if ($offset !== strlen($bytes)) {
            throw new InvalidSpbException('SPP-META-CBM-TRAILING', 'Compiler Build Manifest has trailing bytes.');
        }
    }

    public static function domainSeparatedDigest(string $cbm): string
    {
        self::validate($cbm);
        return hash('sha256', "SPP-COMPILER-BUILD-ID-V1\x00" . $cbm);
    }

    public static function buildId(string $cbm): string
    {
        return substr(self::domainSeparatedDigest($cbm), 0, 32);
    }

    private static function u16(string $bytes, int $offset): int
    {
        return unpack('n', substr($bytes, $offset, 2))[1];
    }

    private static function u32(string $bytes, int $offset): int
    {
        return unpack('N', substr($bytes, $offset, 4))[1];
    }
}
