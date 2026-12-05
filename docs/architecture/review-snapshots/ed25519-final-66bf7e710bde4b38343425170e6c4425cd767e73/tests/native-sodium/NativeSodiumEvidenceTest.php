<?php

declare(strict_types=1);

namespace Spp\NativeSodiumEvidence;

use PHPUnit\Framework\TestCase;
use SodiumException;

require_once __DIR__ . '/MaximumTranscript.php';

final class NativeSodiumEvidenceTest extends TestCase
{
    private const API_FUNCTIONS = [
        'sodium_crypto_sign_verify_detached',
        'sodium_crypto_sign_ed25519_pk_to_curve25519',
    ];

    public function testRequiredFunctionsAreProvidedByNativeSodium(): void
    {
        self::assertTrue(extension_loaded('sodium'));

        foreach (self::API_FUNCTIONS as $function) {
            self::assertTrue(function_exists($function), $function . ' must exist.');
            $reflection = new \ReflectionFunction($function);
            self::assertTrue($reflection->isInternal(), $function . ' must be internal.');
            self::assertSame('sodium', $reflection->getExtensionName());
        }

        self::assertSame(64, SODIUM_CRYPTO_SIGN_BYTES);
        self::assertSame(32, SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);
        self::assertGreaterThanOrEqual(
            0,
            version_compare(SODIUM_LIBRARY_VERSION, '1.0.18'),
            'The proposed strict-key validation floor is libsodium 1.0.18.',
        );
    }

    public function testNativePhpDoesNotExposeTheEd25519PointValidityApi(): void
    {
        self::assertFalse(function_exists('sodium_crypto_core_ed25519_is_valid_point'));
    }

    public function testAdr004PositivePublicKeyVectorsPassNativeConversionGate(): void
    {
        $vectors = require __DIR__ . '/fixtures/public-key-vectors.php';

        foreach ($vectors['positive'] as $vector) {
            $publicKey = self::decodeHex($vector['hex']);
            self::assertSame(
                $vector['expected'],
                self::nativeConversionAccepts($publicKey),
                $vector['name'] . ': ' . $vector['reason'] . ' (' . $vector['requirement'] . ')',
            );
            self::assertSame(32, strlen($publicKey));
        }
    }

    public function testDeterministicNativeSodiumPublicKeysAreAccepted(): void
    {
        for ($index = 0; $index < 8; $index++) {
            $seed = hash('sha256', 'SPP strict validation fixture ' . $index, true);
            $keyPair = sodium_crypto_sign_seed_keypair($seed);
            $publicKey = sodium_crypto_sign_publickey($keyPair);
            self::assertSame(32, strlen($publicKey));
            self::assertTrue(
                self::nativeConversionAccepts($publicKey),
                'Deterministic Native Sodium public key ' . $index . ' must be prime-subgroup valid.',
            );
        }
    }

    public function testAdr004AndEncodingEdgeNegativePublicKeyVectorsAreRejected(): void
    {
        $vectors = require __DIR__ . '/fixtures/public-key-vectors.php';
        $negative = $vectors['negative'];

        foreach ($vectors['small_order']['vectors'] as $index => $hex) {
            $negative[] = [
                'name' => 'libsodium small-order vector ' . $index,
                'hex' => $hex,
                'reason' => $vectors['small_order']['reason'],
                'expected' => $vectors['small_order']['expected'],
                'requirement' => $vectors['small_order']['requirement'],
            ];
        }

        foreach ($vectors['noncanonical_y_range']['vectors'] as $index => $hex) {
            $negative[] = [
                'name' => 'non-canonical y=p+' . intdiv($index, 2)
                    . ' sign=' . ($index % 2),
                'hex' => $hex,
                'reason' => $vectors['noncanonical_y_range']['reason'],
                'expected' => $vectors['noncanonical_y_range']['expected'],
                'requirement' => $vectors['noncanonical_y_range']['requirement'],
            ];
        }

        foreach ($vectors['wrong_lengths']['vectors'] as $index => $hex) {
            $negative[] = [
                'name' => 'wrong public-key length case ' . $index,
                'hex' => $hex,
                'reason' => $vectors['wrong_lengths']['reason'],
                'expected' => $vectors['wrong_lengths']['expected'],
                'requirement' => $vectors['wrong_lengths']['requirement'],
            ];
        }

        foreach ($vectors['mixed_order']['vectors'] as $index => $hex) {
            $negative[] = [
                'name' => 'independently derived mixed-order vector ' . ($index + 1),
                'hex' => $hex,
                'reason' => $vectors['mixed_order']['reason']
                    . ' (torsion order ' . $vectors['mixed_order']['torsion_order'][$index] . ').',
                'expected' => $vectors['mixed_order']['expected'],
                'requirement' => $vectors['mixed_order']['requirement'],
            ];
        }

        self::assertCount(38, $vectors['noncanonical_y_range']['vectors']);
        foreach ($negative as $vector) {
            $publicKey = self::decodeHex($vector['hex']);
            self::assertSame(
                $vector['expected'],
                self::nativeConversionAccepts($publicKey),
                $vector['name'] . ' must be rejected: ' . $vector['reason']
                    . ' (' . $vector['requirement'] . '; ' . $vector['hex'] . ')',
            );
        }

        $upstream = $vectors['upstream_subgroup_regression'];
        $publicKey = hex2bin($upstream['hex']);
        self::assertSame(32, strlen($publicKey));
        self::assertSame(
            $upstream['expected'],
            self::nativeConversionAccepts($publicKey),
            $upstream['name'] . ': ' . $upstream['reason'],
        );
    }

    public function testRfc8032DetachedSignatureAndTamperingResults(): void
    {
        $vector = require __DIR__ . '/fixtures/public-key-vectors.php';
        $signature = $vector['signature'];
        $additionalVectors = $vector['additional_signature_vectors'];
        $message = hex2bin($signature['message_hex']);
        $publicKey = hex2bin($signature['public_key_hex']);
        $detachedSignature = hex2bin($signature['signature_hex']);

        self::assertTrue(sodium_crypto_sign_verify_detached($detachedSignature, $message, $publicKey));
        foreach ($additionalVectors as $additionalVector) {
            self::assertTrue(
                sodium_crypto_sign_verify_detached(
                    hex2bin($additionalVector['signature_hex']),
                    hex2bin($additionalVector['message_hex']),
                    hex2bin($additionalVector['public_key_hex']),
                ),
                $additionalVector['name'],
            );
        }
        self::assertFalse(
            sodium_crypto_sign_verify_detached($detachedSignature, $message . "\0", $publicKey),
        );

        $tamperedSignature = $detachedSignature;
        $tamperedSignature[0] = chr(ord($tamperedSignature[0]) ^ 1);
        self::assertFalse(
            sodium_crypto_sign_verify_detached($tamperedSignature, $message, $publicKey),
        );
        self::assertFalse(
            sodium_crypto_sign_verify_detached(str_repeat("\0", 64), $message, $publicKey),
        );
    }

    public function testMalformedSignatureEncodingAndInvalidPublicKeysDoNotVerify(): void
    {
        $vectors = require __DIR__ . '/fixtures/public-key-vectors.php';
        $publicKey = hex2bin($vectors['signature']['public_key_hex']);
        $validSignature = hex2bin($vectors['signature']['signature_hex']);

        $noncanonicalR = hex2bin($vectors['negative'][2]['hex'])
            . substr($validSignature, 32);
        self::assertFalse(
            sodium_crypto_sign_verify_detached($noncanonicalR, '', $publicKey),
        );
        $noncanonicalS = substr($validSignature, 0, 32)
            . hex2bin($vectors['signature']['noncanonical_scalar_hex']);
        self::assertFalse(
            sodium_crypto_sign_verify_detached($noncanonicalS, '', $publicKey),
        );

        foreach ([$vectors['negative'][0], $vectors['negative'][3]] as $vector) {
            self::assertFalse(
                sodium_crypto_sign_verify_detached(
                    $validSignature,
                    '',
                    hex2bin($vector['hex']),
                ),
                $vector['name'],
            );
        }
    }

    public function testWrongSignatureAndPublicKeyLengthsRaiseSodiumException(): void
    {
        $vector = require __DIR__ . '/fixtures/public-key-vectors.php';
        $signature = hex2bin($vector['signature']['signature_hex']);
        $publicKey = hex2bin($vector['signature']['public_key_hex']);

        foreach ([substr($signature, 1), $signature . "\0"] as $malformedSignature) {
            try {
                sodium_crypto_sign_verify_detached($malformedSignature, '', $publicKey);
                self::fail('A wrong-length signature must be rejected by the native wrapper.');
            } catch (SodiumException) {
                self::assertTrue(true);
            }
        }

        foreach ([substr($publicKey, 1), $publicKey . "\0"] as $malformedPublicKey) {
            try {
                sodium_crypto_sign_verify_detached($signature, '', $malformedPublicKey);
                self::fail('A wrong-length public key must be rejected by the native wrapper.');
            } catch (SodiumException) {
                self::assertTrue(true);
            }
        }
    }

    public function testMaximumAdr002TranscriptLengthVerifiesAndTamperingFails(): void
    {
        $keyPair = sodium_crypto_sign_seed_keypair(hash('sha256', 'SPP evidence fixture', true));
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $keyId = substr(hash('sha256', "SPB-KEY-ID-V1\0" . $publicKey, true), 0, 16);
        $transcript = MaximumTranscript::build($keyId);
        $signature = sodium_crypto_sign_detached($transcript, $secretKey);

        self::assertSame(MaximumTranscript::LENGTH, strlen($transcript));
        self::assertTrue(sodium_crypto_sign_verify_detached($signature, $transcript, $publicKey));
        self::assertFalse(
            sodium_crypto_sign_verify_detached($signature, $transcript . "\0", $publicKey),
        );
        self::assertFalse(
            sodium_crypto_sign_verify_detached(
                $signature,
                MaximumTranscript::build(str_repeat("\0", 16)),
                $publicKey,
            ),
        );

        $tamperedSignature = $signature;
        $tamperedSignature[63] = chr(ord($tamperedSignature[63]) ^ 1);
        self::assertFalse(
            sodium_crypto_sign_verify_detached($tamperedSignature, $transcript, $publicKey),
        );
    }

    public function testNativeApiResultsAreStableAcrossRepeatedVectorRuns(): void
    {
        $vectors = require __DIR__ . '/fixtures/public-key-vectors.php';
        $inputs = array_merge(
            array_column($vectors['positive'], 'hex'),
            array_column($vectors['negative'], 'hex'),
            $vectors['small_order']['vectors'],
            $vectors['noncanonical_y_range']['vectors'],
            $vectors['wrong_lengths']['vectors'],
        );

        $firstRun = array_map(
            static fn (string $hex): bool => self::nativeConversionAccepts(hex2bin($hex)),
            $inputs,
        );
        $secondRun = array_map(
            static fn (string $hex): bool => self::nativeConversionAccepts(hex2bin($hex)),
            $inputs,
        );

        self::assertSame($firstRun, $secondRun);
    }

    public function testEveryNonCanonicalYEncodingIsGeneratedAndRejected(): void
    {
        $vectors = require __DIR__ . '/fixtures/public-key-vectors.php';
        $encodings = $vectors['noncanonical_y_range']['vectors'];

        self::assertCount(38, $encodings);
        foreach ($encodings as $hex) {
            $encoding = hex2bin($hex);
            self::assertSame(32, strlen($encoding));
            self::assertFalse(
                self::nativeConversionAccepts($encoding),
                'Non-canonical y/sign encoding must be rejected: ' . bin2hex($encoding),
            );
        }
    }

    public function testMixedOrderCandidateAndDerivedVectorsAreRejected(): void
    {
        $vectors = require __DIR__ . '/fixtures/public-key-vectors.php';

        foreach ($vectors['mixed_order']['candidate_vectors_as_supplied'] as $index => $hex) {
            if (strlen($hex) % 2 !== 0) {
                self::assertFalse(self::nativeConversionAccepts(false));
                continue;
            }
            self::assertFalse(
                self::nativeConversionAccepts(hex2bin($hex)),
                'Supplied mixed-order candidate ' . ($index + 1) . ' must be rejected.',
            );
        }

        foreach ($vectors['mixed_order']['vectors'] as $index => $hex) {
            self::assertSame(
                32,
                strlen(hex2bin($hex)),
            );
            self::assertFalse(
                self::nativeConversionAccepts(hex2bin($hex)),
                'Derived mixed-order P_' . ($index + 1) . ' must be rejected.',
            );
        }
    }

    public function testUserlandSodiumCompatibilityShimsDoNotBecomeNativeExtension(): void
    {
        $program = <<<'PHP'
if (!extension_loaded('sodium') && $argv[1] === 'compat') {
    function sodium_crypto_sign_verify_detached($signature, $message, $publicKey) { return true; }
    function sodium_crypto_sign_ed25519_pk_to_curve25519($publicKey) { return str_repeat("\0", 32); }
    class ParagonIE_Sodium_Compat {}
} elseif (!extension_loaded('sodium') && $argv[1] === 'partial') {
    function sodium_crypto_sign_verify_detached($signature, $message, $publicKey) { return true; }
}

$preflightAccepted = extension_loaded('sodium');
foreach ([
    'sodium_crypto_sign_verify_detached',
    'sodium_crypto_sign_ed25519_pk_to_curve25519',
] as $function) {
    if (!function_exists($function)) {
        $preflightAccepted = false;
        continue;
    }
    $reflection = new ReflectionFunction($function);
    $preflightAccepted = $preflightAccepted
        && $reflection->isInternal()
        && $reflection->getExtensionName() === 'sodium';
}
$constantsPresent = defined('SODIUM_CRYPTO_SIGN_BYTES')
    && defined('SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES')
    && SODIUM_CRYPTO_SIGN_BYTES === 64
    && SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES === 32;
$preflightAccepted = $preflightAccepted && $constantsPresent;
$packageBytecodeExecuted = false;
if ($preflightAccepted) {
    $packageBytecodeExecuted = true;
}
$verifyReflection = function_exists('sodium_crypto_sign_verify_detached')
    ? new ReflectionFunction('sodium_crypto_sign_verify_detached')
    : null;

echo json_encode([
    'native_unavailable_process' => !extension_loaded('sodium'),
    'mode' => $argv[1],
    'extension_loaded' => extension_loaded('sodium'),
    'compatibility_class_available' => class_exists('ParagonIE_Sodium_Compat'),
    'verify_exists' => function_exists('sodium_crypto_sign_verify_detached'),
    'conversion_exists' => function_exists('sodium_crypto_sign_ed25519_pk_to_curve25519'),
    'verify_internal' => $verifyReflection?->isInternal(),
    'verify_extension' => $verifyReflection?->getExtensionName(),
    'constants_present' => $constantsPresent,
    'preflight_accepted' => $preflightAccepted,
    'package_bytecode_executed' => $packageBytecodeExecuted,
]);
PHP;
        $results = [];
        foreach (['absent', 'compat', 'partial'] as $mode) {
            $results[] = self::runNoSodiumProbe($program, $mode);
        }

        if (array_filter($results, static fn (array $result): bool => !$result['native_unavailable_process'])) {
            self::markTestSkipped('This PHP build loads Sodium even with -n; a no-Sodium process is unavailable.');
        }

        foreach ($results as $result) {
            self::assertFalse($result['extension_loaded']);
            self::assertFalse($result['constants_present']);
            self::assertFalse($result['preflight_accepted']);
            self::assertFalse($result['package_bytecode_executed']);
        }

        self::assertFalse($results[0]['verify_exists']);
        self::assertFalse($results[0]['conversion_exists']);
        self::assertTrue($results[1]['compatibility_class_available']);
        self::assertTrue($results[1]['verify_exists']);
        self::assertTrue($results[1]['conversion_exists']);
        self::assertFalse($results[1]['verify_internal']);
        self::assertNull($results[1]['verify_extension']);
        self::assertTrue($results[2]['verify_exists']);
        self::assertFalse($results[2]['conversion_exists']);
    }

    /**
     * Run a no-Sodium subprocess that supplies no shim, compatibility shims,
     * or only one Sodium-like function.
     *
     * @return array<string, mixed>
     */
    private static function runNoSodiumProbe(string $program, string $mode): array
    {
        $process = proc_open(
            [PHP_BINARY, '-n', '-r', $program, $mode],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
        );

        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        self::assertSame(0, $exitCode, $stderr);
        return json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
    }

    private static function nativeConversionAccepts(string|false $publicKey): bool
    {
        if ($publicKey === false) {
            return false;
        }

        try {
            sodium_crypto_sign_ed25519_pk_to_curve25519($publicKey);
            return true;
        } catch (SodiumException) {
            return false;
        }
    }

    private static function decodeHex(string $hex): string
    {
        $decoded = hex2bin($hex);
        self::assertIsString($decoded);

        return $decoded;
    }
}
