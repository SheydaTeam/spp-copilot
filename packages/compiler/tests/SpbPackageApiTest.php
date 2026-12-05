<?php

declare(strict_types=1);

namespace Spp\Tests;

use PHPUnit\Framework\TestCase;
use Spp\Package\PackageReader;
use Spp\Package\PackageInspector;
use Spp\Package\SpbBuilder;
use Spp\Package\PackageSignerInterface;
use Spp\Package\NativeSodiumPreflight;
use Spp\Package\DetachedSignatureVerifier;

final class SpbPackageApiTest extends TestCase
{
    public function testBuilderAndReaderInteroperateWithoutVerifiedState(): void
    {
        $signer = new class implements PackageSignerInterface {
            public function sign(string $transcript): string
            {
                return str_repeat("\x44", 64);
            }
        };

        $builder = new SpbBuilder();
        $bytes = $builder->build([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ], str_repeat("\x22", 16), $signer);

        $container = (new PackageReader())->read($bytes);
        self::assertSame("\x00", $container->getSection('CONS'));
        self::assertSame(5, count($container->getSections()));
        $sign = $container->getSection('SIGN');
        self::assertSame(82, strlen($sign));
        self::assertSame("\x00\x01", substr($sign, 0, 2));
        self::assertSame(str_repeat("\x22", 16), substr($sign, 2, 16));
        self::assertSame(str_repeat("\x44", 64), substr($sign, 18, 64));
    }

    public function testInspectorReportsOnlyUntrustedStructuralState(): void
    {
        $signer = new class implements PackageSignerInterface {
            public function sign(string $transcript): string
            {
                return str_repeat("\x44", 64);
            }
        };
        $bytes = (new \Spp\Package\SpbBuilder())->build([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ], str_repeat("\x22", 16), $signer);

        $inspection = (new PackageInspector())->inspect($bytes);
        self::assertFalse($inspection['verified']);
        self::assertFalse($inspection['trusted']);
        self::assertSame(['META', 'CONS', 'SYMB', 'CODE', 'SIGN'], array_column($inspection['sections'], 'type'));
    }

    public function testNativeSodiumVerifierUsesEphemeralTestKeyWithoutTrustState(): void
    {
        if (!extension_loaded('sodium')) {
            self::markTestSkipped('Native Sodium is unavailable.');
        }

        (new NativeSodiumPreflight())->assertSupported();
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keypair);
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $message = 'SPB test transcript';
        $signature = sodium_crypto_sign_detached($message, $secretKey);

        $verifier = new DetachedSignatureVerifier();
        self::assertTrue($verifier->verify($signature, $message, $publicKey));
        self::assertFalse($verifier->verify(str_repeat("\x00", 64), $message, $publicKey));
    }
}
