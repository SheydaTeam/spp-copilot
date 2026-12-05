<?php

declare(strict_types=1);

namespace Spp\Crypto;

final class Ed25519Field
{
    private const P_HEX = 'edffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff7f';
    private const D_HEX = 'a3785913ca4deb75abd841414d0a700098e879777940c78c73fe6f2bee6c0352';
    private const SQRT_MINUS_ONE_HEX = 'b0a00e4a271beec478e42fad0618432fa7d7fb3d99004d2b0bdfc14f8024832b';

    public static function p(): string
    {
        self::assertSupportedPlatform();
        $value = hex2bin(self::P_HEX);
        return $value === false ? str_repeat("\0", 32) : $value;
    }

    public static function d(): string
    {
        self::assertSupportedPlatform();
        $value = hex2bin(self::D_HEX);
        return $value === false ? str_repeat("\0", 32) : $value;
    }

    public static function sqrtMinusOne(): string
    {
        self::assertSupportedPlatform();
        $value = hex2bin(self::SQRT_MINUS_ONE_HEX);
        return $value === false ? str_repeat("\0", 32) : $value;
    }

    public static function zero(): string
    {
        self::assertSupportedPlatform();
        return str_repeat("\0", 32);
    }

    public static function one(): string
    {
        self::assertSupportedPlatform();
        $value = self::zero();
        $value[0] = "\1";
        return $value;
    }

    public static function two(): string
    {
        self::assertSupportedPlatform();
        $value = self::zero();
        $value[0] = "\2";
        return $value;
    }

    public static function assertSupportedPlatform(): void
    {
        if (PHP_INT_SIZE !== 8) {
            throw new \RuntimeException('Ed25519 operations require 64-bit PHP');
        }
    }

    public static function fromBytes(string $bytes, int $byteCount = 32): string
    {
        self::assertSupportedPlatform();
        $bytes = substr($bytes, 0, min(strlen($bytes), $byteCount));
        $value = str_pad($bytes, 32, "\0");
        $value[31] = chr(ord($value[31]) & 0x7f);
        return $value;
    }

    public static function isCanonical(string $value): bool
    {
        self::assertSupportedPlatform();
        if (strlen($value) !== 32) {
            return false;
        }
        return self::compare($value, self::p()) < 0;
    }

    public static function equals(string $left, string $right): bool
    {
        self::assertSupportedPlatform();
        return strlen($left) === 32
            && strlen($right) === 32
            && hash_equals(
                self::normalizeCanonical($left),
                self::normalizeCanonical($right),
            );
    }

    public static function compare(string $left, string $right): int
    {
        self::assertSupportedPlatform();
        for ($index = 31; $index >= 0; $index--) {
            $leftByte = ord($left[$index]);
            $rightByte = ord($right[$index]);
            if ($leftByte < $rightByte) {
                return -1;
            }
            if ($leftByte > $rightByte) {
                return 1;
            }
        }
        return 0;
    }

    public static function negate(string $value): string
    {
        self::assertSupportedPlatform();
        $value = self::normalizeCanonical($value);
        if (self::equals($value, self::zero())) {
            return self::zero();
        }
        return self::subtract(self::p(), $value);
    }

    public static function add(string $left, string $right): string
    {
        self::assertSupportedPlatform();
        $left = self::normalizeCanonical($left);
        $right = self::normalizeCanonical($right);
        $result = str_repeat("\0", 32);
        $carry = 0;
        for ($index = 0; $index < 32; $index++) {
            $sum = ord($left[$index]) + ord($right[$index]) + $carry;
            $result[$index] = chr($sum & 0xff);
            $carry = intdiv($sum, 256);
        }
        if ($carry !== 0 || self::compare($result, self::p()) >= 0) {
            $result = self::subtractRaw($result, self::p());
        }
        return $result;
    }

    public static function subtract(string $left, string $right): string
    {
        self::assertSupportedPlatform();
        $left = self::normalizeCanonical($left);
        $right = self::normalizeCanonical($right);
        if (self::compare($left, $right) >= 0) {
            return self::subtractRaw($left, $right);
        }
        $sum = self::subtractRaw(self::p(), $right);
        return str_pad(self::addRaw($sum, $left), 32, "\0", STR_PAD_RIGHT);
    }

    public static function multiply(string $left, string $right): string
    {
        self::assertSupportedPlatform();
        $left = self::normalizeCanonical($left);
        $right = self::normalizeCanonical($right);
        $raw = self::multiplyRaw(
            str_split($left),
            str_split($right),
        );
        $value = self::reduceRaw($raw);
        return self::pad32($value);
    }

    public static function square(string $value): string
    {
        self::assertSupportedPlatform();
        return self::multiply($value, $value);
    }

    public static function invert(string $value): string
    {
        self::assertSupportedPlatform();
        $value = self::normalizeCanonical($value);
        if (self::equals($value, self::zero())) {
            throw new \InvalidArgumentException('Cannot invert zero');
        }
        return self::pow($value, '7fffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffeb');
    }

    public static function pow(string $base, string $hexExponent): string
    {
        self::assertSupportedPlatform();
        $base = self::normalizeCanonical($base);
        $result = self::one();
        $hex = str_pad(strtolower($hexExponent), 64, '0', STR_PAD_LEFT);
        for ($nibbleIndex = 0; $nibbleIndex < 64; $nibbleIndex++) {
            $nibble = hexdec($hex[$nibbleIndex]);
            for ($bit = 3; $bit >= 0; $bit--) {
                $result = self::square($result);
                if ((($nibble >> $bit) & 1) === 1) {
                    $result = self::multiply($result, $base);
                }
            }
        }
        return $result;
    }

    public static function toBytes(string $value): string
    {
        self::assertSupportedPlatform();
        if (strlen($value) !== 32) {
            return str_repeat("\0", 32);
        }
        return $value;
    }

    public static function parseScalarByteBit(string $scalar, int $bit): int
    {
        self::assertSupportedPlatform();
        if (strlen($scalar) !== 32 || $bit < 0 || $bit >= 256) {
            throw new \InvalidArgumentException('Invalid scalar');
        }
        $byteIndex = intdiv($bit, 8);
        $bitIndex = $bit % 8;
        return (ord($scalar[$byteIndex]) >> $bitIndex) & 1;
    }

    private static function normalizeCanonical(string $value): string
    {
        if (strlen($value) !== 32) {
            return str_repeat("\0", 32);
        }
        $value = substr($value, 0, 32);
        if (self::compare($value, self::p()) >= 0) {
            return self::subtractRaw($value, self::p());
        }
        return $value;
    }

    private static function subtractRaw(string $left, string $right): string
    {
        $count = max(strlen($left), strlen($right));
        $left = str_pad($left, $count, "\0");
        $right = str_pad($right, $count, "\0");
        $result = str_repeat("\0", $count);
        $borrow = 0;
        for ($index = 0; $index < $count; $index++) {
            $difference = ord($left[$index]) - ord($right[$index]) - $borrow;
            if ($difference < 0) {
                $difference += 256;
                $borrow = 1;
            } else {
                $borrow = 0;
            }
            $result[$index] = chr($difference);
        }
        if ($borrow !== 0) {
            throw new \RuntimeException('Ed25519 raw subtraction underflow');
        }
        return substr($result, 0, 32);
    }

    private static function addRaw(string $left, string $right): string
    {
        $count = max(strlen($left), strlen($right));
        $left = str_pad($left, $count, "\0");
        $right = str_pad($right, $count, "\0");
        $result = str_repeat("\0", $count + 1);
        $carry = 0;
        for ($index = 0; $index < $count; $index++) {
            $sum = ord($left[$index]) + ord($right[$index]) + $carry;
            $result[$index] = chr($sum & 0xff);
            $carry = intdiv($sum, 256);
        }
        if ($carry !== 0) {
            $result[$count] = chr($carry);
        }
        return rtrim($result, "\0");
    }

    private static function multiplyRaw(array $left, array $right): array
    {
        $raw = array_fill(0, count($left) + count($right), 0);
        for ($leftIndex = 0; $leftIndex < count($left); $leftIndex++) {
            $leftByte = ord($left[$leftIndex]);
            for ($rightIndex = 0; $rightIndex < count($right); $rightIndex++) {
                $raw[$leftIndex + $rightIndex] += $leftByte * ord($right[$rightIndex]);
            }
        }
        $carry = 0;
        for ($index = 0; $index < count($raw); $index++) {
            $sum = $raw[$index] + $carry;
            $raw[$index] = $sum & 0xff;
            $carry = intdiv($sum, 256);
        }
        return $raw;
    }

    private static function reduceRaw(array $raw): array
    {
        $value = $raw;
        for ($iteration = 0; $iteration < 8; $iteration++) {
            $highestBit = self::rawHighestBit($value);
            if ($highestBit < 255) {
                break;
            }
            $low = self::lower255($value);
            $high = self::shiftRight255($value);
            $highBytes = str_repeat("\0", count($high));
            for ($index = 0; $index < count($high); $index++) {
                $highBytes[$index] = chr($high[$index]);
            }
            $highTimes19 = self::multiplyRaw(
                str_split($highBytes),
                [chr(19)],
            );
            $sum = array_fill(0, max(count($low), count($highTimes19)), 0);
            $carry = 0;
            for ($index = 0; $index < count($sum); $index++) {
                $lowByte = $index < count($low) ? $low[$index] : 0;
                $highByte = $index < count($highTimes19) ? $highTimes19[$index] : 0;
                $total = $lowByte + $highByte + $carry;
                $sum[$index] = $total & 0xff;
                $carry = intdiv($total, 256);
            }
            if ($carry !== 0) {
                $sum[] = $carry;
            }
            $value = $sum;
        }

        while (count($value) > 32) {
            array_pop($value);
        }
        $valueString = str_repeat("\0", 32);
        for ($index = 0; $index < min(32, count($value)); $index++) {
            $valueString[$index] = chr($value[$index]);
        }
        for ($attempt = 0; $attempt < 4 && self::compare($valueString, self::p()) >= 0; $attempt++) {
            $valueString = self::subtractRaw($valueString, self::p());
        }
        if (self::compare($valueString, self::p()) >= 0) {
            throw new \RuntimeException('Ed25519 field reduction invariant failure');
        }
        return str_split($valueString);
    }

    private static function rawHighestBit(array $value): int
    {
        $count = count($value);
        for ($index = $count - 1; $index >= 0; $index--) {
            if ($value[$index] !== 0) {
                for ($bit = 7; $bit >= 0; $bit--) {
                    if ((($value[$index] >> $bit) & 1) === 1) {
                        return $index * 8 + $bit;
                    }
                }
            }
        }
        return -1;
    }

    private static function lower255(array $value): array
    {
        $count = 32;
        $result = array_fill(0, $count, 0);
        for ($index = 0; $index < 31; $index++) {
            $result[$index] = $index < count($value) ? $value[$index] : 0;
        }
        $byte31 = $index < count($value) ? $value[31] : 0;
        $result[31] = $byte31 & 0x7f;
        return $result;
    }

    private static function shiftRight255(array $value): array
    {
        $result = [];
        for ($index = 0; $index < 33; $index++) {
            $byte31 = $index + 31;
            $byte32 = $index + 32;
            $low = $byte31 < count($value) ? $value[$byte31] : 0;
            $high = $byte32 < count($value) ? $value[$byte32] : 0;
            $shifted = ((($low >> 7) & 0x01) | (($high << 1) & 0xff)) & 0xff;
            $result[$index] = $shifted;
        }
        while (count($result) > 0 && end($result) === 0) {
            array_pop($result);
        }
        return $result;
    }

    private static function pad32(array $value): string
    {
        $result = str_repeat("\0", 32);
        for ($index = 0; $index < min(32, count($value)); $index++) {
            $byte = is_string($value[$index]) ? ord($value[$index]) : $value[$index];
            $result[$index] = chr($byte);
        }
        return $result;
    }
}
