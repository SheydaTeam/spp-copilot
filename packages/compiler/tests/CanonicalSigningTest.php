<?php

declare(strict_types=1);

namespace Spp\Tests;

use PHPUnit\Framework\TestCase;
use Spp\Package\CanonicalSigning;
use Spp\Package\InvalidSpbException;
use Spp\Package\SignEnvelope;

final class CanonicalSigningTest extends TestCase
{
    public function testBuildsExactAdr002TranscriptWithUnknownOptionalSection(): void
    {
        $header = str_repeat("\x01", 64);
        $metaEntry = 'META' . pack('N', 1) . pack('J', 96) . pack('J', 4) . str_repeat("\x00", 8);
        $consEntry = 'CONS' . pack('N', 1) . pack('J', 100) . pack('J', 1) . str_repeat("\x00", 8);
        $symbEntry = 'SYMB' . pack('N', 1) . pack('J', 101) . pack('J', 1) . str_repeat("\x00", 8);
        $codeEntry = 'CODE' . pack('N', 1) . pack('J', 102) . pack('J', 1) . str_repeat("\x00", 8);
        $unknownEntry = 'ZZZZ' . pack('N', 0) . pack('J', 103) . pack('J', 3) . str_repeat("\x00", 8);
        $signEntry = 'SIGN' . pack('N', 1) . pack('J', 106) . pack('J', 82) . str_repeat("\x00", 8);

        $entries = [
            ['type' => 'META', 'directoryEntry' => $metaEntry, 'payload' => "\x10\x20\x30\x40"],
            ['type' => 'CONS', 'directoryEntry' => $consEntry, 'payload' => "\x00"],
            ['type' => 'SYMB', 'directoryEntry' => $symbEntry, 'payload' => "\x00"],
            ['type' => 'CODE', 'directoryEntry' => $codeEntry, 'payload' => "\x00"],
            ['type' => 'ZZZZ', 'directoryEntry' => $unknownEntry, 'payload' => "\xaa\xbb\xcc"],
            ['type' => 'SIGN', 'directoryEntry' => $signEntry, 'payload' => "\x00\x01" . str_repeat("\x22", 16) . str_repeat("\x33", 64)],
        ];

        $transcript = CanonicalSigning::buildTranscript($header, $entries);

        $expected = "SPBPKG01-MANIFEST-V1\x00"
            . $header
            . pack('N', 6)
            . $metaEntry . hash('sha256', "\x10\x20\x30\x40", true)
            . $consEntry . hash('sha256', "\x00", true)
            . $symbEntry . hash('sha256', "\x00", true)
            . $codeEntry . hash('sha256', "\x00", true)
            . $unknownEntry . hash('sha256', "\xaa\xbb\xcc", true)
            . $signEntry . substr($entries[5]['payload'], 0, 18);

        self::assertSame($expected, $transcript);
    }

    public function testSignEnvelopeIsExactly82BytesAndRejectsWrongLengths(): void
    {
        $keyId = str_repeat("\x22", 16);
        $signature = str_repeat("\x33", 64);
        $envelope = SignEnvelope::encode($keyId, $signature);

        self::assertSame(82, strlen($envelope));
        self::assertSame("\x00\x01", substr($envelope, 0, 2));
        self::assertSame($keyId, substr($envelope, 2, 16));
        self::assertSame($signature, substr($envelope, 18, 64));

        $this->expectException(InvalidSpbException::class);
        SignEnvelope::encode(str_repeat("\x22", 15), $signature);
    }
}
