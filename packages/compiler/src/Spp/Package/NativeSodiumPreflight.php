<?php

declare(strict_types=1);

namespace Spp\Package;

final class NativeSodiumPreflight
{
    public function assertSupported(): void
    {
        if (PHP_INT_SIZE !== 8) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-PLATFORM-64BIT-REQUIRED',
                '64-bit PHP is required.',
            );
        }
        if (!extension_loaded('sodium')) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'Native PHP Sodium is required.',
            );
        }
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'The native detached-signature function is unavailable.',
            );
        }
        $reflection = new \ReflectionFunction('sodium_crypto_sign_verify_detached');
        if ($reflection->isInternal() === false
            || $reflection->getExtensionName() !== 'sodium') {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'The detached-signature function is not provided by native PHP Sodium.',
            );
        }
        if (!defined('SODIUM_CRYPTO_SIGN_BYTES')
            || !defined('SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES')
            || SODIUM_CRYPTO_SIGN_BYTES !== 64
            || SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== 32) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'Native Sodium Ed25519 key/signature constants are invalid.',
            );
        }
        $message = '';
        $publicKey = hex2bin('d75a980182b10ab7d54bfed3c964073a0ee172f3daa62325af021a68f707511a');
        $signature = hex2bin(
            'e5564300c360ac729086e2cc806e828a84877f1eb8e5d974d873e06522490155'
            . '5fb8821590a33bacc61e39701cf9b46bd25bf5f0595bbe24655141438e7a100b',
        );
        if ($publicKey === false || $signature === false
            || strlen($publicKey) !== 32
            || strlen($signature) !== 64) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'Native Sodium preflight RFC 8032 fixture is malformed.',
            );
        }
        try {
            $valid = sodium_crypto_sign_verify_detached($signature, $message, $publicKey);
            $tamperedSignature = $signature;
            $tamperedSignature[0] = chr(ord($tamperedSignature[0]) ^ 1);
            $invalid = sodium_crypto_sign_verify_detached($tamperedSignature, $message, $publicKey);
            $invalidMessage = sodium_crypto_sign_verify_detached(
                $signature,
                "\x00",
                $publicKey,
            );
        } catch (\Throwable $exception) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'Native Sodium preflight known-answer check failed.',
            );
        }
        if ($valid !== true || $invalid !== false || $invalidMessage !== false) {
            throw new NativeSodiumPreflightException(
                'SPP-RT-CRYPTO-NATIVE-SODIUM-REQUIRED',
                'Native Sodium preflight known-answer or tampering check failed.',
            );
        }
    }
}
