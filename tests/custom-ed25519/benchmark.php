<?php

declare(strict_types=1);

use Spp\Crypto\Ed25519PublicKeyValidator;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$fixtureData = json_decode(
    file_get_contents(__DIR__ . '/fixtures/deterministic-public-keys.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$keys = array_column($fixtureData['fixtures'], 'public_key_hex');
if (count($keys) < 32) {
    throw new RuntimeException('The validator benchmark requires 32 fixed public-key fixtures.');
}

$rounds = 5;
$results = [];
$benchmarkStartedAt = hrtime(true);
foreach ([1, 5, 10, 20, 32] as $entryCount) {
    $batch = array_slice($keys, 0, $entryCount);
    $startedAt = hrtime(true);
    for ($round = 0; $round < $rounds; $round++) {
        foreach ($batch as $publicKeyHex) {
            $publicKey = hex2bin($publicKeyHex);
            if ($publicKey === false || !Ed25519PublicKeyValidator::validate($publicKey)) {
                throw new RuntimeException('A fixed prime-order fixture failed validation.');
            }
        }
    }

    $elapsedSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;
    $validationCount = $entryCount * $rounds;
    $results[] = [
        'entries' => $entryCount,
        'rounds' => $rounds,
        'validation_count' => $validationCount,
        'total_runtime_seconds' => $elapsedSeconds,
        'average_seconds_per_key' => $elapsedSeconds / $validationCount,
        'peak_php_memory_bytes' => memory_get_peak_usage(true),
    ];
}

echo json_encode([
    'php_version' => PHP_VERSION,
    'php_int_size' => PHP_INT_SIZE,
    'os' => PHP_OS_FAMILY,
    'architecture' => php_uname('m'),
    'sapi' => PHP_SAPI,
    'native_sodium_loaded' => extension_loaded('sodium'),
    'fixture_count' => count($keys),
    'benchmark_runtime_seconds' => (hrtime(true) - $benchmarkStartedAt) / 1_000_000_000,
    'measurements' => $results,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
