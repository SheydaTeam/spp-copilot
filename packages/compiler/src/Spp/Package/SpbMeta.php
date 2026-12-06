<?php

declare(strict_types=1);

namespace Spp\Package;

final class SpbMeta
{
    private string $bytes;
    private array $fields;

    private function __construct(string $bytes, array $fields)
    {
        $this->bytes = $bytes;
        $this->fields = $fields;
    }

    public static function parse(string $bytes): self
    {
        if (PHP_INT_SIZE !== 8) {
            throw new InvalidSpbException('SPP-META-ARCH-64', 'SPB META parsing requires 64-bit PHP.');
        }
        $length = strlen($bytes);
        if ($length < 20 || $length > 4096) {
            throw new InvalidSpbException('SPP-META-SIZE', 'SPB META size must be 20-4096 bytes.');
        }
        if (substr($bytes, 0, 8) !== 'SPBMETA1') {
            throw new InvalidSpbException('SPP-META-MAGIC', 'Invalid SPB META magic.');
        }
        if (self::u16($bytes, 8) !== 1) {
            throw new InvalidSpbException('SPP-META-MAJOR', 'Unsupported SPB META major version.');
        }
        $minor = self::u16($bytes, 10);
        if (self::u32($bytes, 12) !== $length) {
            throw new InvalidSpbException('SPP-META-LENGTH', 'SPB META declared length mismatch.');
        }
        $fieldCount = self::u16($bytes, 16);
        if ($fieldCount < 1 || $fieldCount > 64) {
            throw new InvalidSpbException('SPP-META-FIELD-COUNT', 'SPB META field count is invalid.');
        }
        if (self::u16($bytes, 18) !== 0) {
            throw new InvalidSpbException('SPP-META-RESERVED', 'SPB META reserved field must be zero.');
        }

        $offset = 20;
        $fields = [];
        $previousTag = 0;
        for ($index = 0; $index < $fieldCount; $index++) {
            if ($offset + 4 > $length) {
                throw new InvalidSpbException('SPP-META-TRUNCATED', 'SPB META TLV header is truncated.');
            }
            $tag = self::u16($bytes, $offset);
            $valueLength = self::u16($bytes, $offset + 2);
            $offset += 4;
            if ($tag <= $previousTag) {
                throw new InvalidSpbException('SPP-META-TLV-ORDER', 'SPB META TLV fields are not sorted or are duplicate.');
            }
            if ($valueLength > 4096 || $offset + $valueLength > $length) {
                throw new InvalidSpbException('SPP-META-TLV-RANGE', 'SPB META TLV range is invalid.');
            }
            $value = substr($bytes, $offset, $valueLength);
            $offset += $valueLength;

            if (($tag & 0x8000) === 0) {
                if ($minor !== 0) {
                    throw new InvalidSpbException('SPP-META-UNKNOWN-NONCRITICAL', 'Unsupported unknown non-critical META field.');
                }
                $previousTag = $tag;
                continue;
            }
            if ($tag < 0x8001 || $tag > 0x800B) {
                throw new InvalidSpbException('SPP-META-UNKNOWN-CRITICAL', 'Unknown critical SPB META field.');
            }
            $fields[$tag] = $value;
            $previousTag = $tag;
        }
        if ($offset !== $length) {
            throw new InvalidSpbException('SPP-META-TRAILING', 'SPB META has trailing bytes.');
        }

        $requiredLengths = [
            0x8001 => [1, 64],
            0x8002 => [16, 16],
            0x8003 => [6, 6],
            0x8004 => [6, 6],
            0x8005 => [6, 6],
            0x8006 => [6, 6],
            0x8007 => [6, 6],
            0x8008 => [6, 6],
            0x8009 => [6, 6],
            0x800A => [16, 16],
            0x800B => [2, 130],
        ];
        foreach ($requiredLengths as $tag => $range) {
            if (!isset($fields[$tag])) {
                throw new InvalidSpbException('SPP-META-MISSING', 'Required SPB META field is missing.');
            }
            $valueLength = strlen($fields[$tag]);
            if ($valueLength < $range[0] || $valueLength > $range[1]) {
                throw new InvalidSpbException('SPP-META-FIELD-LENGTH', 'SPB META field length is invalid.');
            }
        }

        $productId = $fields[0x8001];
        if (!preg_match('/\A[a-z0-9][a-z0-9._-]{0,63}\z/D', $productId)) {
            throw new InvalidSpbException('SPP-META-PRODUCT-ID', 'Invalid SPB META product ID.');
        }

        $packageId = $fields[0x8002];
        $versionByte = ord($packageId[6]);
        $variantByte = ord($packageId[8]);
        if (($versionByte & 0xf0) !== 0x40 || ($variantByte & 0xc0) !== 0x80) {
            throw new InvalidSpbException('SPP-META-PACKAGE-ID', 'SPB META package ID is not a valid UUIDv4.');
        }

        $versions = [];
        foreach ([0x8003, 0x8004, 0x8005, 0x8006, 0x8007, 0x8008, 0x8009] as $tag) {
            $value = $fields[$tag];
            $versions[$tag] = [
                self::u16($value, 0),
                self::u16($value, 2),
                self::u16($value, 4),
            ];
        }
        if ($versions[0x8003] !== [1, 0, 0]) {
            throw new InvalidSpbException('SPP-META-FORMAT-VERSION', 'SPB format version must be 1.0.0.');
        }
        if ($versions[0x8004] !== [1, 0, 0]) {
            throw new InvalidSpbException('SPP-META-PROFILE-VERSION', 'Bytecode profile version must be 1.0.0.');
        }
        if (self::compareVersion($versions[0x8005], $versions[0x8006]) > 0) {
            throw new InvalidSpbException('SPP-META-RUNTIME-RANGE', 'Invalid Runtime version range.');
        }
        if (self::compareVersion($versions[0x8007], $versions[0x8008]) > 0) {
            throw new InvalidSpbException('SPP-META-PHP-RANGE', 'Invalid PHP version range.');
        }

        $features = $fields[0x800B];
        $featureCount = self::u16($features, 0);
        if ($featureCount > 64 || strlen($features) !== 2 + ($featureCount * 2)) {
            throw new InvalidSpbException('SPP-META-FEATURES', 'SPB META required-feature encoding is invalid.');
        }
        $previousFeature = 0;
        for ($index = 0; $index < $featureCount; $index++) {
            $feature = self::u16($features, 2 + ($index * 2));
            if ($featureCount > 0 && $feature <= $previousFeature) {
                throw new InvalidSpbException('SPP-META-FEATURES', 'Required feature IDs are not sorted and unique.');
            }
            $previousFeature = $feature;
        }

        $fields['_bytes'] = $bytes;
        return new self($bytes, $fields);
    }

    public function serialize(): string
    {
        return $this->bytes;
    }

    public function getProductId(): string
    {
        return $this->fields[0x8001];
    }

    public function getSpbFormatVersion(): array
    {
        $value = $this->fields[0x8003];
        return [self::u16($value, 0), self::u16($value, 2), self::u16($value, 4)];
    }

    public function getMinPhpVersion(): array
    {
        $value = $this->fields[0x8007];
        return [self::u16($value, 0), self::u16($value, 2), self::u16($value, 4)];
    }

    public function getMaxPhpVersion(): array
    {
        $value = $this->fields[0x8008];
        return [self::u16($value, 0), self::u16($value, 2), self::u16($value, 4)];
    }

    private static function compareVersion(array $left, array $right): int
    {
        for ($index = 0; $index < 3; $index++) {
            if ($left[$index] !== $right[$index]) {
                return $left[$index] <=> $right[$index];
            }
        }
        return 0;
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
