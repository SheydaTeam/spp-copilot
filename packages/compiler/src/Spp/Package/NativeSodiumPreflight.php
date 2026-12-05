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
    }
}
