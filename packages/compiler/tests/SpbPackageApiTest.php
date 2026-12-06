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
use Spp\Package\PackageSignatureVerifier;
use Spp\Package\InvalidSpbException;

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

    public function testCompleteSignedPackageVerifiesAndRejectsTranscriptTampering(): void
    {
        if (!extension_loaded('sodium')) {
            self::markTestSkipped('Native Sodium is unavailable.');
        }

        $keyPair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $keyId = substr(hash('sha256', "SPB-KEY-ID-V1\0" . $publicKey, true), 0, 16);
        $signer = new class($secretKey) implements PackageSignerInterface {
            private string $secretKey;

            public function __construct(string $secretKey)
            {
                $this->secretKey = $secretKey;
            }

            public function sign(string $transcript): string
            {
                return sodium_crypto_sign_detached($transcript, $this->secretKey);
            }
        };

        $bytes = (new SpbBuilder())->build([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ], $keyId, $signer);

        $verifier = new PackageSignatureVerifier();
        self::assertTrue($verifier->verify($bytes, $publicKey));

        $container = (new PackageReader())->read($bytes);
        $meta = $container->getSections()[0];
        $tampered = substr($bytes, 0, $meta['offset']) . "\x01" . substr($bytes, $meta['offset'] + 1);
        $tampered = substr_replace($tampered, self::u64be(strlen($tampered)), 36, 8);
        self::assertFalse($verifier->verify($tampered, $publicKey));

        $sign = $container->getSection('SIGN');
        $signOffset = $container->getSections()[4]['offset'];
        $modifiedKeyId = substr_replace($sign, "\x55", 2, 1);
        $modifiedKeyIdPackage = substr($bytes, 0, $signOffset) . $modifiedKeyId . substr($bytes, $signOffset + 82);
        $modifiedKeyIdPackage = substr_replace($modifiedKeyIdPackage, self::u64be(strlen($modifiedKeyIdPackage)), 36, 8);
        self::assertFalse($verifier->verify($modifiedKeyIdPackage, $publicKey));
    }

    public function testStructuralPaddingAndSignatureTamperingUseSeparateLayers(): void
    {
        if (!extension_loaded('sodium')) {
            self::markTestSkipped('Native Sodium is unavailable.');
        }

        $keyPair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $keyId = substr(hash('sha256', "SPB-KEY-ID-V1\0" . $publicKey, true), 0, 16);
        $signer = new class($secretKey) implements PackageSignerInterface {
            private string $secretKey;

            public function __construct(string $secretKey)
            {
                $this->secretKey = $secretKey;
            }

            public function sign(string $transcript): string
            {
                return sodium_crypto_sign_detached($transcript, $this->secretKey);
            }
        };
        $bytes = (new SpbBuilder())->build([
            'META' => str_repeat("\x00", 148),
            'CONS' => "\x00",
            'SYMB' => "\x00",
            'CODE' => "\x00",
        ], $keyId, $signer);

        $container = (new PackageReader())->read($bytes);
        $meta = $container->getSections()[0];
        $paddingTampered = substr($bytes, 0, $meta['offset'] + $meta['length'])
            . "\x00"
            . substr($bytes, $meta['offset'] + $meta['length']);
        $paddingTampered = substr_replace(
            $paddingTampered,
            self::u64be(strlen($paddingTampered)),
            36,
            8,
        );

        $verifier = new PackageSignatureVerifier();
        try {
            $verifier->verify($paddingTampered, $publicKey);
            self::fail('Structural padding tampering must be rejected before signature verification.');
        } catch (InvalidSpbException $exception) {
            self::assertStringStartsWith('SPP-PKG-', $exception->getDiagnosticCode());
        }

        $signOffset = $container->getSections()[4]['offset'];
        $signatureTampered = substr($bytes, 0, $signOffset + 18)
            . "\x00"
            . substr($bytes, $signOffset + 19);
        self::assertFalse($verifier->verify($signatureTampered, $publicKey));
    }

    private static function u64be(int $value): string
    {
        return pack('N', intdiv($value, 4294967296)) . pack('N', $value % 4294967296);
    }
}
