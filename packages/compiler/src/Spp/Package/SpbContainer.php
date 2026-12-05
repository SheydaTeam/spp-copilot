<?php

declare(strict_types=1);

namespace Spp\Package;

final class SpbContainer
{
    private array $sections;

    private function __construct(array $sections)
    {
        $this->sections = $sections;
    }

    public static function parse(string $bytes): self
    {
        if (PHP_INT_SIZE !== 8) {
            throw new InvalidSpbException('SPP-PKG-ARCH-64', 'SPB containers require 64-bit PHP.');
        }
        $packageSize = strlen($bytes);
        if ($packageSize < 64) {
            throw new InvalidSpbException('SPP-PKG-TRUNCATED', 'SPB package is shorter than the header.');
        }
        if ($packageSize > 268435456) {
            throw new InvalidSpbException('SPP-PKG-SIZE', 'SPB package exceeds 256 MiB.');
        }
        if (substr($bytes, 0, 8) !== 'SPBPKG01') {
            throw new InvalidSpbException('SPP-PKG-MAGIC', 'Invalid SPB magic.');
        }
        if (self::u16be($bytes, 8) !== 1 || self::u16be($bytes, 10) !== 0) {
            throw new InvalidSpbException('SPP-PKG-VERSION', 'Unsupported SPB format version.');
        }
        if (self::u32be($bytes, 12) !== 64) {
            throw new InvalidSpbException('SPP-PKG-HEADER-SIZE', 'SPB header size must be 64.');
        }
        if (self::u32be($bytes, 16) !== 0) {
            throw new InvalidSpbException('SPP-PKG-FLAGS', 'SPB package flags must be zero.');
        }

        $sectionCount = self::u32be($bytes, 20);
        if ($sectionCount < 5 || $sectionCount > 32) {
            throw new InvalidSpbException('SPP-PKG-COUNT', 'SPB section count must be 5-32.');
        }
        if (self::u32be($bytes, 24) !== 32) {
            throw new InvalidSpbException('SPP-PKG-DIRECTORY-SIZE', 'Directory entry size must be 32.');
        }
        if (self::u64beBounded($bytes, 28, 'SPP-PKG-DIRECTORY-OFFSET') !== 64) {
            throw new InvalidSpbException('SPP-PKG-DIRECTORY-OFFSET', 'Directory offset must be 64.');
        }
        $declaredSize = self::u64beBounded($bytes, 36, 'SPP-PKG-SIZE');
        if ($declaredSize !== $packageSize) {
            throw new InvalidSpbException(
                'SPP-PKG-SIZE-MISMATCH',
                'SPB package size does not match input length: declared=' . $declaredSize . ', actual=' . $packageSize,
            );
        }
        if (substr($bytes, 44, 20) !== str_repeat("\x00", 20)) {
            throw new InvalidSpbException('SPP-PKG-RESERVED', 'SPB header reserved bytes must be zero.');
        }

        $directorySize = $sectionCount * 32;
        if ($directorySize > 1024) {
            throw new InvalidSpbException('SPP-PKG-DIRECTORY-BOUNDS', 'SPB directory exceeds 1 KiB.');
        }
        $directoryEnd = 64 + $directorySize;
        if ($directoryEnd > $packageSize) {
            throw new InvalidSpbException('SPP-PKG-DIRECTORY-TRUNCATED', 'SPB directory is truncated.');
        }

        $recognized = [
            'META' => 0,
            'CONS' => 1,
            'SYMB' => 2,
            'CLAS' => 3,
            'FUNC' => 4,
            'CODE' => 5,
            'EXCP' => 6,
            'IMPT' => 7,
            'SMAP' => 8,
        ];
        $required = ['META', 'CONS', 'SYMB', 'CODE', 'SIGN'];
        $entries = [];
        $seen = [];
        $unknownTypes = [];
        $previousRecognizedRank = -1;
        $unknownPhase = false;

        for ($index = 0; $index < $sectionCount; $index++) {
            $entryOffset = 64 + ($index * 32);
            $type = substr($bytes, $entryOffset, 4);
            if (!preg_match('/\A[A-Z0-9_]{4}\z/', $type)) {
                throw new InvalidSpbException('SPP-PKG-SECTION-TYPE', 'Invalid SPB section type.');
            }
            if (isset($seen[$type])) {
                throw new InvalidSpbException('SPP-PKG-DUPLICATE', 'Duplicate SPB section type.');
            }
            $seen[$type] = true;

            $flags = self::u32be($bytes, $entryOffset + 4);
            if (($flags & (~1)) !== 0) {
                throw new InvalidSpbException(
                    'SPP-PKG-SECTION-FLAGS',
                    'Unsupported SPB section flags for ' . $type . ': ' . $flags,
                );
            }
            $sectionOffset = self::u64beBounded($bytes, $entryOffset + 8, 'SPP-PKG-OFFSET');
            $sectionLength = self::u64beBounded($bytes, $entryOffset + 16, 'SPP-PKG-LENGTH');
            if ($sectionLength > 134217728) {
                throw new InvalidSpbException('SPP-PKG-SECTION-SIZE', 'SPB section exceeds 128 MiB.');
            }

            $known = array_key_exists($type, $recognized);
            if ($type === 'SIGN') {
                if ($index !== $sectionCount - 1) {
                    throw new InvalidSpbException('SPP-PKG-SIGN-ORDER', 'SIGN must be the final directory entry.');
                }
            } elseif (!$known) {
                if (($flags & 1) !== 0) {
                    throw new InvalidSpbException('SPP-PKG-UNKNOWN-CRITICAL', 'Unknown critical SPB section.');
                }
                $unknownPhase = true;
                $unknownTypes[] = $type;
            } else {
                if ($unknownPhase) {
                    throw new InvalidSpbException('SPP-PKG-SECTION-ORDER', 'Recognized sections must precede unknown optional sections.');
                }
                $rank = $recognized[$type];
                if ($rank <= $previousRecognizedRank) {
                    throw new InvalidSpbException('SPP-PKG-SECTION-ORDER', 'Recognized SPB section order is invalid.');
                }
                $previousRecognizedRank = $rank;
            }

            if (in_array($type, $required, true) || in_array($type, ['CLAS', 'FUNC', 'EXCP', 'IMPT'], true)) {
                if (($flags & 1) === 0) {
                    throw new InvalidSpbException('SPP-PKG-SECTION-FLAGS', 'Mandatory SPB section flag is missing.');
                }
            }

            if (substr($bytes, $entryOffset + 24, 8) !== str_repeat("\x00", 8)) {
                throw new InvalidSpbException('SPP-PKG-DIRECTORY-RESERVED', 'Directory entry reserved bytes must be zero.');
            }

            $entries[] = new SpbSection($type, $flags, $sectionOffset, $sectionLength, '');
        }

        $sortedUnknown = $unknownTypes;
        sort($sortedUnknown, SORT_STRING);
        if ($unknownTypes !== $sortedUnknown) {
            throw new InvalidSpbException('SPP-PKG-UNKNOWN-ORDER', 'Unknown optional sections are not sorted.');
        }

        foreach ($required as $type) {
            if (!isset($seen[$type])) {
                throw new InvalidSpbException('SPP-PKG-MISSING', 'Required SPB section is missing: ' . $type);
            }
        }
        if (!isset($seen['SIGN']) || $entries[count($entries) - 1]->getType() !== 'SIGN') {
            throw new InvalidSpbException('SPP-PKG-SIGN-ORDER', 'SIGN must be the final section.');
        }

        $previousEnd = $directoryEnd;
        $sectionsWithPayload = [];
        foreach ($entries as $index => $section) {
            $offset = $section->getOffset();
            $length = $section->getLength();
            $expectedOffset = $index === 0
                ? $directoryEnd
                : self::alignUp($previousEnd, 8);

            if ($offset !== $expectedOffset) {
                throw new InvalidSpbException('SPP-PKG-PADDING', 'SPB section placement is not canonical.');
            }
            if (($offset % 8) !== 0) {
                throw new InvalidSpbException('SPP-PKG-ALIGNMENT', 'SPB section offset is not 8-byte aligned.');
            }
            if ($offset < $previousEnd) {
                throw new InvalidSpbException('SPP-PKG-OVERLAP', 'SPB sections overlap or are out of order.');
            }
            if ($offset > $packageSize - $length) {
                throw new InvalidSpbException('SPP-PKG-RANGE', 'SPB section range exceeds package size.');
            }
            if (substr($bytes, $previousEnd, $offset - $previousEnd) !== str_repeat("\x00", $offset - $previousEnd)) {
                throw new InvalidSpbException('SPP-PKG-PADDING', 'SPB padding must contain only zero bytes.');
            }
            $previousEnd = $offset + $length;
        }

        $sign = $entries[count($entries) - 1];
        if ($sign->getLength() !== 82) {
            throw new InvalidSpbException('SPP-PKG-SIGN-SIZE', 'SIGN payload must be exactly 82 bytes.');
        }
        if ($sign->getOffset() + 82 !== $packageSize) {
            throw new InvalidSpbException('SPP-PKG-SIGN-RANGE', 'SIGN payload must end at package size.');
        }
        $signPayload = substr($bytes, $sign->getOffset(), 82);
        if (self::u16be($signPayload, 0) !== 1) {
            throw new InvalidSpbException('SPP-PKG-SIGN-ALGORITHM', 'Unsupported SPB signing algorithm.');
        }

        foreach ($entries as $section) {
            $payload = substr($bytes, $section->getOffset(), $section->getLength());
            $sectionsWithPayload[] = new SpbSection(
                $section->getType(),
                $section->getFlags(),
                $section->getOffset(),
                $section->getLength(),
                $payload,
            );
        }

        return new self($sectionsWithPayload);
    }

    public function serialize(): string
    {
        $count = count($this->sections);
        $directoryEnd = 64 + ($count * 32);
        $header = 'SPBPKG01'
            . pack('n', 1)
            . pack('n', 0)
            . pack('N', 64)
            . pack('N', 0)
            . pack('N', $count)
            . pack('N', 32)
            . self::u64beEncode(64)
            . self::u64beEncode($directoryEnd)
            . str_repeat("\x00", 20);

        $directory = '';
        $body = '';
        $previousEnd = $directoryEnd;
        foreach ($this->sections as $index => $section) {
            $offset = $index === 0
                ? $directoryEnd
                : self::alignUp($previousEnd, 8);
            $directory .= $section->getType()
                . pack('N', $section->getFlags())
                . self::u64beEncode($offset)
                . self::u64beEncode(strlen($section->getPayload()))
                . str_repeat("\x00", 8);
            $body .= str_repeat("\x00", $offset - $previousEnd);
            $body .= $section->getPayload();
            $previousEnd = $offset + strlen($section->getPayload());
        }

        $packageSize = 64 + ($count * 32) + strlen($body);
        $header = substr($header, 0, 36) . self::u64beEncode($packageSize) . substr($header, 44);
        return $header . $directory . $body;
    }

    public function getSections(): array
    {
        $result = [];
        foreach ($this->sections as $section) {
            $result[] = [
                'type' => $section->getType(),
                'flags' => $section->getFlags(),
                'offset' => $section->getOffset(),
                'length' => $section->getLength(),
                'payload' => $section->getPayload(),
            ];
        }
        return $result;
    }

    public function getSection(string $type): string
    {
        if (!preg_match('/\A[A-Z0-9_]{4}\z/', $type)) {
            throw new InvalidSpbException('SPP-PKG-SECTION-TYPE', 'Invalid SPB section type lookup.');
        }
        foreach ($this->sections as $section) {
            if ($section->getType() === $type) {
                return $section->getPayload();
            }
        }
        throw new SpbSectionNotFoundException($type);
    }

    private static function u16be(string $bytes, int $offset): int
    {
        return unpack('n', substr($bytes, $offset, 2))[1];
    }

    private static function u32be(string $bytes, int $offset): int
    {
        return unpack('N', substr($bytes, $offset, 4))[1];
    }

    private static function u64beBounded(string $bytes, int $offset, string $code): int
    {
        $high = unpack('N', substr($bytes, $offset, 4))[1];
        if ($high !== 0) {
            throw new InvalidSpbException($code, 'Unsigned 64-bit SPB value exceeds supported bounds.');
        }
        return unpack('N', substr($bytes, $offset + 4, 4))[1];
    }

    private static function u64beEncode(int $value): string
    {
        if ($value < 0 || $value > 268435456) {
            throw new InvalidSpbException('SPP-PKG-SIZE', 'Cannot encode out-of-range u64 SPB value.');
        }
        return pack('N', 0) . pack('N', $value);
    }

    private static function alignUp(int $value, int $alignment): int
    {
        return $value + ((8 - ($value % 8)) % 8);
    }
}
