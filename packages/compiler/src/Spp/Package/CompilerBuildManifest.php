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
        $fields = [];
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
            $fields[$field] = substr($bytes, $offset, $length);
            $offset += $length;
        }
        if ($offset !== strlen($bytes)) {
            throw new InvalidSpbException('SPP-META-CBM-TRAILING', 'Compiler Build Manifest has trailing bytes.');
        }

        self::validateFieldOne($fields[1] ?? null);
        self::validateFieldTwo($fields[2] ?? null);
        self::validatePathInventory($fields[3] ?? null, 3, 16);
        self::validatePathInventory($fields[4] ?? null, 4, 64);
        self::validateToolchain($fields[5] ?? null);
    }

    public static function domainSeparatedDigest(string $cbm): string
    {
        self::validate($cbm);
        return hash('sha256', "SPP-COMPILER-BUILD-ID-V1\x00" . $cbm);
    }

    public static function buildId(string $cbm): string
    {
        $hex = substr(self::domainSeparatedDigest($cbm), 0, 32);
        $raw = hex2bin($hex);
        if ($raw === false || strlen($raw) !== 16) {
            throw new InvalidSpbException('SPP-META-CBM-BUILD-ID', 'Compiler build ID must contain 16 raw bytes.');
        }
        return $raw;
    }

    private static function validateFieldOne(?string $value): void
    {
        if ($value === null || strlen($value) !== 6) {
            throw new InvalidSpbException('SPP-META-CBM-COMPILER-VERSION', 'Compiler version must contain three u16 components.');
        }
    }

    private static function validateFieldTwo(?string $value): void
    {
        if ($value === null) {
            throw new InvalidSpbException('SPP-META-CBM-SOURCE-REVISION', 'Compiler source revision is missing.');
        }
        $algorithm = ord($value[0]);
        $objectLength = strlen($value) - 1;
        if ($algorithm === 1 && $objectLength !== 20) {
            throw new InvalidSpbException('SPP-META-CBM-SOURCE-REVISION', 'Git SHA-1 source revision must contain 20 raw bytes.');
        }
        if ($algorithm === 2 && $objectLength !== 32) {
            throw new InvalidSpbException('SPP-META-CBM-SOURCE-REVISION', 'Git SHA-256 source revision must contain 32 raw bytes.');
        }
        if ($algorithm !== 1 && $algorithm !== 2) {
            throw new InvalidSpbException('SPP-META-CBM-SOURCE-REVISION', 'Unsupported compiler source revision algorithm.');
        }
    }

    private static function validatePathInventory(?string $value, int $field, int $maximumCount): void
    {
        if ($value === null || strlen($value) < 2) {
            throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory is missing or truncated.');
        }
        $count = self::u16($value, 0);
        if ($count < 1 || $count > $maximumCount) {
            throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory count is out of range.');
        }
        $offset = 2;
        $previousPath = '';
        $seenPaths = [];
        for ($index = 0; $index < $count; $index++) {
            if ($offset + 2 > strlen($value)) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory entry is truncated.');
            }
            $pathLength = self::u16($value, $offset);
            $offset += 2;
            if ($pathLength < 1 || $pathLength > 255 || $offset + $pathLength + 32 > strlen($value)) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory path length is invalid.');
            }
            $path = substr($value, $offset, $pathLength);
            $offset += $pathLength;
            if (!preg_match('/\A[\x20-\x7E]+\z/D', $path)
                || str_starts_with($path, '/')
                || str_contains($path, '\\')
                || str_contains($path, '//')
                || str_ends_with($path, '/')) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory path is not normalized ASCII.');
            }
            $parts = explode('/', $path);
            if (in_array('.', $parts, true) || in_array('..', $parts, true) || in_array('', $parts, true)) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory path contains forbidden components.');
            }
            if ($previousPath !== '' && strcmp($previousPath, $path) >= 0) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory paths are duplicate or unsorted.');
            }
            if (isset($seenPaths[$path])) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory path is duplicated.');
            }
            $seenPaths[$path] = true;
            $previousPath = $path;

            $digest = substr($value, $offset, 32);
            $offset += 32;
            if (strlen($digest) !== 32) {
                throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory SHA-256 digest length is invalid.');
            }
        }
        if ($offset !== strlen($value)) {
            throw new InvalidSpbException('SPP-META-CBM-INVENTORY', 'CBM inventory has trailing or missing bytes.');
        }
    }

    private static function validateToolchain(?string $value): void
    {
        if ($value === null || strlen($value) < 2) {
            throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM toolchain inventory is missing or truncated.');
        }
        $count = self::u16($value, 0);
        if ($count < 1 || $count > 32) {
            throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM toolchain count is out of range.');
        }
        $offset = 2;
        $previousName = '';
        $seenNames = [];
        for ($index = 0; $index < $count; $index++) {
            if ($offset + 2 > strlen($value)) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM toolchain name length is truncated.');
            }
            $nameLength = self::u16($value, $offset);
            $offset += 2;
            if ($nameLength < 1 || $nameLength > 64 || $offset + $nameLength + 2 > strlen($value)) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool name length is invalid.');
            }
            $name = substr($value, $offset, $nameLength);
            $offset += $nameLength;
            if (!preg_match('/\A[a-z0-9][a-z0-9._-]{0,63}\z/D', $name)) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool name is invalid.');
            }
            if ($previousName !== '' && strcmp($previousName, $name) >= 0) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool names are duplicate or unsorted.');
            }
            if (isset($seenNames[$name])) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool name is duplicated.');
            }
            $seenNames[$name] = true;
            $previousName = $name;

            if ($offset + 2 > strlen($value)) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool version length is truncated.');
            }
            $versionLength = self::u16($value, $offset);
            $offset += 2;
            if ($versionLength < 1 || $versionLength > 64 || $offset + $versionLength > strlen($value)) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool version length is invalid.');
            }
            $version = substr($value, $offset, $versionLength);
            $offset += $versionLength;
            if (!preg_match('/\A[\x21-\x7E]+\z/D', $version) || preg_match('/\s/', $version)) {
                throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM tool version is not printable ASCII without whitespace.');
            }
        }
        if ($offset !== strlen($value)) {
            throw new InvalidSpbException('SPP-META-CBM-TOOLCHAIN', 'CBM toolchain has trailing or missing bytes.');
        }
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
