<?php

declare(strict_types=1);

namespace Spp\Tests;

use PHPUnit\Framework\TestCase;
use Spp\Package\CompilerBuildManifest;
use Spp\Package\InvalidSpbException;
use Spp\Package\SpbMeta;

final class SpbMetaTest extends TestCase
{
    public function testGoldenMetaFixtureIs148BytesAndParses(): void
    {
        $meta = SpbMeta::parse(hex2bin(
            '5350424d455441310001000000000094'
            . '000b0000'
            . '8001000861636d652e737070'
            . '8002001000112233445546778899aabbccddeeff'
            . '80030006000100000000'
            . '80040006000100000000'
            . '80050006000100000000'
            . '80060006000100020000'
            . '80070006000800000000'
            . '8008000600080005ffff'
            . '80090006000100020003'
            . '800a0010e952905694f02bc90a4df32e7f93dab0'
            . '800b00020000',
        ));

        self::assertSame(148, strlen($meta->serialize()));
        self::assertSame('acme.spp', $meta->getProductId());
        self::assertSame([1, 0, 0], $meta->getSpbFormatVersion());
        self::assertSame([8, 0, 0], $meta->getMinPhpVersion());
        self::assertSame([8, 5, 65535], $meta->getMaxPhpVersion());
    }

    public function testCanonicalCbmMatchesDeclaredDigestAndBuildId(): void
    {
        $cbm = self::goldenCbm();
        self::assertSame(206, strlen($cbm));
        self::assertSame(
            'fd2f219f87ca967a86fec80b5faac72948e416f5e9b1930ae02c8151f332bcf5',
            hash('sha256', $cbm),
        );
        self::assertSame(
            'e952905694f02bc90a4df32e7f93dab020e8ec841069f80cc168df04229dc171',
            CompilerBuildManifest::domainSeparatedDigest($cbm),
        );
        self::assertSame(
            'e952905694f02bc90a4df32e7f93dab0',
            bin2hex(CompilerBuildManifest::buildId($cbm)),
        );
    }

    public function testRejectsMetaWithWrongLengthAndReservedBytes(): void
    {
        $bytes = hex2bin(
            '5350424d455441310001000000000094'
            . '000b0000'
            . '8001000861636d652e737070'
            . '8002001000112233445546778899aabbccddeeff'
            . '80030006000100000000'
            . '80040006000100000000'
            . '80050006000100000000'
            . '80060006000100020000'
            . '80070006000800000000'
            . '8008000600080005ffff'
            . '80090006000100020003'
            . '800a0010e952905694f02bc90a4df32e7f93dab0'
            . '800b00020000',
        );
        $bytes = substr($bytes, 0, 18) . "\x01\x00" . substr($bytes, 20);

        $this->expectException(InvalidSpbException::class);
        SpbMeta::parse($bytes);
    }

    public function testRejectsCbmWithInvalidSourceRevisionEncoding(): void
    {
        $cbm = self::goldenCbm();
        $fieldTwoOffset = 34;
        $cbm = substr_replace($cbm, "\x00", $fieldTwoOffset, 1);

        $this->expectException(InvalidSpbException::class);
        CompilerBuildManifest::validate($cbm);
    }

    public function testRejectsDuplicateUnknownNoncriticalTlvTags(): void
    {
        $bytes = hex2bin(
            '5350424d455441310001000000000094'
            . '000b0000'
            . '8001000861636d652e737070'
            . '8002001000112233445546778899aabbccddeeff'
            . '80030006000100000000'
            . '80040006000100000000'
            . '80050006000100000000'
            . '80060006000100020000'
            . '80070006000800000000'
            . '8008000600080005ffff'
            . '80090006000100020003'
            . '800a0010e952905694f02bc90a4df32e7f93dab0'
            . '800b00020000',
        );
        $duplicateUnknown = pack('n', 0x4001) . pack('n', 1) . "\x01"
            . pack('n', 0x4001) . pack('n', 1) . "\x02";
        $bytes = substr($bytes, 0, 20) . $duplicateUnknown . substr($bytes, 20);
        $bytes = substr_replace($bytes, pack('N', strlen($bytes)), 12, 4);
        $bytes = substr_replace($bytes, pack('n', 13), 16, 2);

        $this->expectException(InvalidSpbException::class);
        SpbMeta::parse($bytes);
    }

    private static function goldenCbm(): string
    {
        return hex2bin(
            '53505043424d310000010000000500000001000000060001000200030002000000150101010101010101010101010101010101010101010003000000310001000d636f6d706f7365722e6c6f636b36b9964bfced2054d1de53dd66eadaf6e5ec964fdea3289cfb664f6abd490952000400000035000100116275696c642f636f6e6669672e6a736f6e586fb1f20a9a89f6772e69f2ceca3b41b3cd2ef9c80d6c3a249ff92ee7301df600050000001f00020008636f6d706f7365720005322e382e3000037068700005382e332e36',
        );
    }
}
