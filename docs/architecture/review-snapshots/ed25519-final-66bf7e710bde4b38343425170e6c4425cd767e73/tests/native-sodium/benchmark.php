<?php

declare(strict_types=1);

use Spp\NativeSodiumEvidence\MaximumTranscript;

require_once __DIR__ . '/MaximumTranscript.php';

if (!extension_loaded('sodium')
    || !function_exists('sodium_crypto_sign_verify_detached')
    || !function_exists('sodium_crypto_sign_seed_keypair')
) {
    fwrite(STDERR, "Native PHP Sodium is required for this benchmark.\n");
    exit(1);
}

$keyPair = sodium_crypto_sign_seed_keypair(hash('sha256', 'SPP evidence fixture', true));
$secretKey = sodium_crypto_sign_secretkey($keyPair);
$publicKey = sodium_crypto_sign_publickey($keyPair);
$keyId = substr(hash('sha256', "SPB-KEY-ID-V1\0" . $publicKey, true), 0, 16);
$transcript = MaximumTranscript::build($keyId);
$signature = sodium_crypto_sign_detached($transcript, $secretKey);

$firstStart = hrtime(true);
$firstResult = sodium_crypto_sign_verify_detached($signature, $transcript, $publicKey);
$firstCallNs = hrtime(true) - $firstStart;
if (!$firstResult) {
    fwrite(STDERR, "Native Sodium rejected the benchmark fixture.\n");
    exit(1);
}

$batches = [];
$iterations = 1000;
foreach ([1, 5, 10, 20] as $batchSize) {
    $start = hrtime(true);
    for ($iteration = 0; $iteration < $iterations; $iteration++) {
        for ($operation = 0; $operation < $batchSize; $operation++) {
            if (!sodium_crypto_sign_verify_detached($signature, $transcript, $publicKey)) {
                fwrite(STDERR, "Native Sodium verification failed during benchmarking.\n");
                exit(1);
            }
        }
    }
    $elapsedNs = hrtime(true) - $start;
    $operations = $batchSize * $iterations;
    $batches[] = [
        'batch_size' => $batchSize,
        'iterations' => $iterations,
        'operations' => $operations,
        'elapsed_ns' => $elapsedNs,
        'average_ns_per_verification' => $elapsedNs / $operations,
        'cache' => 'none',
        'request_phase' => 'warm after first native call',
    ];
}

$cpuModel = null;
$cpuInfo = @file_get_contents('/proc/cpuinfo');
if ($cpuInfo !== false && preg_match('/^model name\\s*:\\s*(.+)$/m', $cpuInfo, $matches)) {
    $cpuModel = trim($matches[1]);
}

echo json_encode([
    'php_version' => PHP_VERSION,
    'sapi' => PHP_SAPI,
    'libsodium_version' => defined('SODIUM_LIBRARY_VERSION') ? SODIUM_LIBRARY_VERSION : null,
    'extension_loaded' => extension_loaded('sodium'),
    'backend' => 'native sodium_crypto_sign_verify_detached($signature, $message, $publicKey)',
    'transcript_bytes' => strlen($transcript),
    'cpu_model' => $cpuModel,
    'os' => php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
    'first_call_ns' => $firstCallNs,
    'batches' => $batches,
    'peak_php_memory_bytes' => memory_get_peak_usage(true),
    'benchmark_scope' => 'PHP CLI API microbenchmark; not a Runtime or full-request benchmark',
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
