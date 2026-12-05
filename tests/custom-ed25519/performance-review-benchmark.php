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
$entryCounts = [1, 2, 3, 5, 10, 20, 32];

$validateBatch = static function (array $publicKeys): float {
    $startedAt = hrtime(true);
    foreach ($publicKeys as $publicKeyHex) {
        $publicKey = hex2bin($publicKeyHex);
        if ($publicKey === false || !Ed25519PublicKeyValidator::validate($publicKey)) {
            throw new RuntimeException('A fixed prime-order fixture failed validation.');
        }
    }

    return (hrtime(true) - $startedAt) / 1_000_000_000;
};

if (($argv[1] ?? null) === '--cold-worker') {
    $entryCount = (int) ($argv[2] ?? 0);
    if (!in_array($entryCount, $entryCounts, true)) {
        throw new InvalidArgumentException('Unsupported cold-worker batch size.');
    }

    $seconds = $validateBatch(array_slice($keys, 0, $entryCount));
    echo json_encode([
        'entry_count' => $entryCount,
        'validation_seconds' => $seconds,
        'peak_php_memory_bytes' => memory_get_peak_usage(true),
    ], JSON_THROW_ON_ERROR), PHP_EOL;
    exit(0);
}

$coldSamples = 2;
$warmRounds = 2;
$measurements = [];
foreach ($entryCounts as $entryCount) {
    $coldWallTimes = [];
    $coldValidationTimes = [];
    $coldPeakMemory = [];
    for ($sample = 0; $sample < $coldSamples; $sample++) {
        $command = escapeshellarg(PHP_BINARY)
            . ' -n '
            . escapeshellarg(__FILE__)
            . ' --cold-worker '
            . $entryCount;
        $startedAt = hrtime(true);
        exec($command, $output, $exitCode);
        $wallSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;
        if ($exitCode !== 0 || count($output) !== 1) {
            throw new RuntimeException('Cold-worker process failed.');
        }
        $workerResult = json_decode($output[0], true, 512, JSON_THROW_ON_ERROR);
        $output = [];
        if ($workerResult['entry_count'] !== $entryCount) {
            throw new RuntimeException('Cold-worker returned a mismatched batch size.');
        }
        $coldWallTimes[] = $wallSeconds;
        $coldValidationTimes[] = $workerResult['validation_seconds'];
        $coldPeakMemory[] = $workerResult['peak_php_memory_bytes'];
    }

    $batch = array_slice($keys, 0, $entryCount);
    $warmStartedAt = hrtime(true);
    for ($round = 0; $round < $warmRounds; $round++) {
        $validateBatch($batch);
    }
    $warmSeconds = (hrtime(true) - $warmStartedAt) / 1_000_000_000;
    $warmValidationCount = $entryCount * $warmRounds;

    $measurements[] = [
        'entries' => $entryCount,
        'cold_fresh_process_samples' => $coldSamples,
        'cold_process_wall_average_seconds' => array_sum($coldWallTimes) / $coldSamples,
        'cold_process_wall_average_seconds_per_key' =>
            array_sum($coldWallTimes) / ($coldSamples * $entryCount),
        'cold_validator_body_average_seconds' =>
            array_sum($coldValidationTimes) / $coldSamples,
        'cold_peak_php_memory_bytes' => max($coldPeakMemory),
        'warm_repeated_rounds' => $warmRounds,
        'warm_total_runtime_seconds' => $warmSeconds,
        'warm_average_seconds_per_key' => $warmSeconds / $warmValidationCount,
        'warm_peak_php_memory_bytes' => memory_get_peak_usage(true),
    ];
}

$scalarOrder = hex2bin('edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010');
if ($scalarOrder === false) {
    throw new RuntimeException('Failed to decode the fixed scalar order.');
}

echo json_encode([
    'php_version' => PHP_VERSION,
    'php_int_size' => PHP_INT_SIZE,
    'os' => PHP_OS_FAMILY,
    'architecture' => php_uname('m'),
    'sapi' => PHP_SAPI,
    'native_sodium_loaded' => extension_loaded('sodium'),
    'entry_counts' => $entryCounts,
    'operation_counts_per_accepted_key' => [
        'accounting' => 'static source call-graph count; decoder branches reported as ranges',
        'scalar_bits' => 253,
        'scalar_one_bits' => 73,
        'point_doublings' => 253,
        'point_additions' => 73,
        'point_add_formula_invocations' => 326,
        'subgroup_field_additions' => 1304,
        'subgroup_field_subtractions' => 1304,
        'subgroup_field_multiplications' => 3586,
        'total_field_additions' => 1306,
        'total_field_subtractions_range' => [1306, 1308],
        'total_field_multiplications_range' => [3848, 3850],
        'total_field_squares_range' => [266, 267],
        'field_pow_calls' => 1,
        'pow_expansion' => '256 squares and 251 multiplications',
    ],
    'cold_sample_count' => $coldSamples,
    'warm_round_count' => $warmRounds,
    'measurements' => $measurements,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
