<?php

declare(strict_types=1);

use Spp\NativeSodiumEvidence\MaximumTranscript;

require_once __DIR__ . '/MaximumTranscript.php';

if (!extension_loaded('sodium')
    || !function_exists('sodium_crypto_sign_verify_detached')
    || !function_exists('sodium_crypto_sign_ed25519_pk_to_curve25519')
) {
    fwrite(STDERR, "Native PHP Sodium APIs are unavailable.\n");
    exit(1);
}

$vectors = require __DIR__ . '/fixtures/public-key-vectors.php';
$validation = [];
foreach (array_merge(
    $vectors['positive'],
    $vectors['negative'],
    array_map(
        static fn (string $hex): array => ['name' => 'small-order:' . $hex, 'hex' => $hex],
        $vectors['small_order']['vectors'],
    ),
    array_map(
        static fn (string $hex): array => ['name' => 'noncanonical-y:' . $hex, 'hex' => $hex],
        $vectors['noncanonical_y_range']['vectors'],
    ),
    array_map(
        static fn (string $hex): array => ['name' => 'wrong-length:' . $hex, 'hex' => $hex],
        $vectors['wrong_lengths']['vectors'],
    ),
    array_map(
        static fn (string $hex): array => ['name' => 'mixed-order:' . $hex, 'hex' => $hex],
        $vectors['mixed_order']['vectors'],
    ),
    array_map(
        static fn (string $hex): array => [
            'name' => 'upstream-subgroup-regression:' . $hex,
            'hex' => $hex,
        ],
        [$vectors['upstream_subgroup_regression']['hex']],
    ),
) as $vector) {
    $publicKey = hex2bin($vector['hex']);
    try {
        sodium_crypto_sign_ed25519_pk_to_curve25519($publicKey);
        $accepted = true;
    } catch (SodiumException) {
        $accepted = false;
    }
    $validation[$vector['name']] = $accepted;
}

$signature = $vectors['signature'];
$seedKeyPair = sodium_crypto_sign_seed_keypair(hash('sha256', 'SPP evidence fixture', true));
$seedPublicKey = sodium_crypto_sign_publickey($seedKeyPair);
$keyId = substr(hash('sha256', "SPB-KEY-ID-V1\0" . $seedPublicKey, true), 0, 16);
$transcript = MaximumTranscript::build($keyId);
$message = hex2bin($signature['message_hex']);
$publicKey = hex2bin($signature['public_key_hex']);
$detachedSignature = hex2bin($signature['signature_hex']);
$additionalSignatures = [];
foreach ($vectors['additional_signature_vectors'] as $vector) {
    $additionalSignatures[$vector['name']] = sodium_crypto_sign_verify_detached(
        hex2bin($vector['signature_hex']),
        hex2bin($vector['message_hex']),
        hex2bin($vector['public_key_hex']),
    );
}

echo json_encode([
    'php_version' => PHP_VERSION,
    'libsodium_version' => SODIUM_LIBRARY_VERSION,
    'extension_loaded' => extension_loaded('sodium'),
    'verify_extension' => (new ReflectionFunction('sodium_crypto_sign_verify_detached'))->getExtensionName(),
    'conversion_extension' => (new ReflectionFunction('sodium_crypto_sign_ed25519_pk_to_curve25519'))->getExtensionName(),
    'point_validity_api_available' => function_exists('sodium_crypto_core_ed25519_is_valid_point'),
    'rfc8032_vector_1' => sodium_crypto_sign_verify_detached($detachedSignature, $message, $publicKey),
    'additional_rfc8032_signatures' => $additionalSignatures,
    'maximum_transcript_length' => strlen($transcript),
    'key_validation_results' => $validation,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
