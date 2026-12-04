<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class OperandCodec
{
    public function encodeUnsigned(int $value): string
    {
        $maximum = PHP_INT_SIZE >= 8 ? 0xffffffff : PHP_INT_MAX;
        if ($value < 0 || $value > $maximum) {
            throw new InvalidBytecodeException('SPP-BC-OPERAND-RANGE', 'Unsigned operand is outside the 32-bit range.');
        }

        $encoded = '';
        do {
            $byte = $value & 0x7f;
            $value = intdiv($value, 128);
            if ($value > 0) {
                $byte |= 0x80;
            }
            $encoded .= chr($byte);
        } while ($value > 0);

        return $encoded;
    }

    public function decodeUnsigned(string $bytes, int &$offset): int
    {
        $start = $offset;
        $length = strlen($bytes);
        if ($offset < 0 || $offset > $length) {
            throw new InvalidBytecodeException('SPP-BC-OPERAND-OFFSET', 'ULEB128 offset is outside the input.');
        }
        $result = 0;
        $factor = 1;

        for ($count = 0; $count < 5; $count++) {
            if ($offset >= $length) {
                throw new InvalidBytecodeException('SPP-BC-OPERAND-TRUNCATED', 'Truncated ULEB128 operand.');
            }
            $byte = ord($bytes[$offset++]);
            $part = $byte & 0x7f;
            if ($count === 4 && $part > 0x0f) {
                throw new InvalidBytecodeException('SPP-BC-OPERAND-OVERFLOW', 'ULEB128 operand exceeds 32 bits.');
            }
            $result += $part * $factor;
            if (($byte & 0x80) === 0) {
                $encoded = substr($bytes, $start, $offset - $start);
                if ($this->encodeUnsigned($result) !== $encoded) {
                    throw new InvalidBytecodeException('SPP-BC-OPERAND-NONCANONICAL', 'ULEB128 operand is not in shortest form.');
                }
                return $result;
            }
            $factor *= 128;
        }

        throw new InvalidBytecodeException('SPP-BC-OPERAND-OVERFLOW', 'ULEB128 operand exceeds five bytes.');
    }
}
