<?php

declare(strict_types=1);

namespace Spp\Tests;

use PHPUnit\Framework\TestCase;
use Spp\Package\InvalidSpbException;
use Spp\Package\SpbContainer;
use Spp\Package\SpbSectionNotFoundException;

final class SpbContainerTest extends TestCase
{
    public function testParsesMinimalCanonicalContainer(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);

        $container = SpbContainer::parse($bytes);

        self::assertCount(5, $container->getSections());
        self::assertSame(148, strlen($container->getSection('META')));
        self::assertSame($bytes, $container->serialize());
    }

    public function testAbsentSectionThrowsAndPresentZeroLengthSectionReturnsEmptyString(): void
    {
        $withAbsent = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        $container = SpbContainer::parse($withAbsent);

        try {
            $container->getSection('SMAP');
            self::fail('Absent section should throw.');
        } catch (SpbSectionNotFoundException $exception) {
            self::assertSame('SMAP', $exception->getSectionType());
        }

        $withZero = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => '',
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        self::assertSame('', SpbContainer::parse($withZero)->getSection('SYMB'));
    }

    public function testRejectsFourEntryContainer(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ], true);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsExcessZeroPadding(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);

        $metaEntry = substr($bytes, 64, 32);
        $metaOffset = self::u64(substr($metaEntry, 8, 8));
        $metaLength = self::u64(substr($metaEntry, 16, 8));
        $insertAt = $metaOffset + $metaLength;
        $tampered = substr($bytes, 0, $insertAt) . "\x00" . substr($bytes, $insertAt);
        substr_replace($tampered, pack('J', strlen($tampered)), 36, 8);

        $tampered = substr_replace($tampered, self::u64be(strlen($tampered)), 36, 8);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($tampered);
    }

    public function testRejectsUnsortedUnknownOptionalSections(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'ZZZZ' => "\x01",
            'AAAA' => "\x02",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ], false, true);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testSortsAndParsesKnownAndUnknownSections(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'AAAA' => "\x02",
            'ZZZZ' => "\x01",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);

        $container = SpbContainer::parse($bytes);
        self::assertSame("\x02", $container->getSection('AAAA'));
        self::assertSame("\x01", $container->getSection('ZZZZ'));
        self::assertSame($bytes, $container->serialize());
    }

    public function testAcceptsFiveAndThirtyTwoEntryBoundaries(): void
    {
        $five = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        self::assertCount(5, SpbContainer::parse($five)->getSections());

        $sections = [
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ];
        for ($index = 0; $index < 27; $index++) {
            $sections[sprintf('A%03d', $index)] = "\x01";
        }
        $sections['SIGN'] = "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64);

        $thirtyTwo = self::buildContainer($sections);
        self::assertCount(32, SpbContainer::parse($thirtyTwo)->getSections());
    }

    public function testRejectsHighU64SectionOffset(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        $metaEntryOffset = 64;
        $bytes = substr_replace($bytes, "\x01", $metaEntryOffset + 8, 1);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsThirtyThreeEntryContainer(): void
    {
        $sections = [
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ];
        for ($index = 0; $index < 28; $index++) {
            $sections[sprintf('B%03d', $index)] = "\x01";
        }
        $sections['SIGN'] = "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64);

        $bytes = self::buildContainer($sections);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsUnsupportedSignAlgorithm(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x02" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsTrailingBytesAfterSign(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        $bytes .= "\x00";

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsHighUnsigned64BitBounds(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        $bytes = substr_replace($bytes, pack('N', 1) . pack('N', 0), 36, 8);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsOverlappingSectionRanges(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        $consEntry = 64 + (1 * 32);
        $bytes = substr_replace($bytes, self::u64be(224), $consEntry + 8, 8);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    public function testRejectsDuplicateAndOutOfPlaceUnknownSections(): void
    {
        $bytes = self::buildContainer([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
            'AAAA' => "\x01",
            'SIGN' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64),
        ]);
        $directorySymb = 64 + (2 * 32);
        $bytes = substr_replace($bytes, 'AAAA', $directorySymb, 4);

        $this->expectException(InvalidSpbException::class);
        SpbContainer::parse($bytes);
    }

    private static function buildContainer(array $sections, bool $omitSign = false, bool $unsortedUnknown = false): string
    {
        $sign = $sections['SIGN'] ?? "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64);

        $recognizedOrder = ['META', 'CONS', 'SYMB', 'CLAS', 'FUNC', 'CODE', 'EXCP', 'IMPT', 'SMAP'];
        $known = [];
        $unknown = [];
        foreach ($sections as $type => $payload) {
            if ($type === 'SIGN') {
                continue;
            }
            if (in_array($type, $recognizedOrder, true)) {
                $known[$type] = $payload;
            } else {
                $unknown[$type] = $payload;
            }
        }

        if ($unsortedUnknown) {
            $unknownTypes = array_reverse(['AAAA', 'ZZZZ']);
        } else {
            $unknownTypes = array_keys($unknown);
            sort($unknownTypes, SORT_STRING);
        }

        $ordered = [];
        foreach ($recognizedOrder as $type) {
            if (array_key_exists($type, $known)) {
                $ordered[$type] = $known[$type];
            }
        }
        foreach ($unknownTypes as $type) {
            if (array_key_exists($type, $unknown)) {
                $ordered[$type] = $unknown[$type];
            }
        }
        if (!$omitSign) {
            $ordered['SIGN'] = $sign;
        }

        $count = count($ordered);
        $directoryEnd = 64 + ($count * 32);
        $offset = $directoryEnd;
        $entries = [];
        $previousEnd = $directoryEnd;
        $first = true;
        foreach ($ordered as $type => $payload) {
            if ($first) {
                $offset = $directoryEnd;
                $first = false;
            } else {
                $offset = self::alignUp($previousEnd, 8);
            }
            $length = strlen($payload);
            $entries[$type] = [
                'payload' => $payload,
                'offset' => $offset,
                'length' => $length,
                'flags' => $type === 'SIGN' || in_array($type, ['META', 'CONS', 'SYMB', 'CODE', 'CLAS', 'FUNC', 'EXCP', 'IMPT'], true) ? 1 : 0,
            ];
            $previousEnd = $offset + $length;
        }

        $packageSize = $previousEnd;
        $header = 'SPBPKG01'
            . pack('n', 1)
            . pack('n', 0)
            . pack('N', 64)
            . pack('N', 0)
            . pack('N', $count)
            . pack('N', 32)
            . self::u64be(64)
            . self::u64be(0)
            . str_repeat("\x00", 20);

        $directory = '';
        foreach ($entries as $type => $entry) {
            $directory .= $type
                . pack('N', $entry['flags'])
                . self::u64be($entry['offset'])
                . self::u64be($entry['length'])
                . str_repeat("\x00", 8);
        }

        $body = '';
        $previousEnd = $directoryEnd;
        foreach ($entries as $entry) {
            $paddingLength = $entry['offset'] - $previousEnd;
            $body .= str_repeat("\x00", $paddingLength);
            $body .= $entry['payload'];
            $previousEnd = $entry['offset'] + $entry['length'];
        }

        $packageSize = strlen($header) + strlen($directory) + strlen($body);
        $header = substr($header, 0, 36) . self::u64be($packageSize) . substr($header, 44);
        return $header . $directory . $body;
    }

    private static function alignUp(int $value, int $alignment): int
    {
        return $value + ((($alignment - ($value % $alignment)) % $alignment));
    }

    private static function u64be(int $value): string
    {
        return pack('N', intdiv($value, 4294967296)) . pack('N', $value % 4294967296);
    }

    private static function u64(string $bytes): int
    {
        $high = unpack('N', substr($bytes, 0, 4))[1];
        $low = unpack('N', substr($bytes, 4, 4))[1];
        return ($high * 4294967296) + $low;
    }
}
