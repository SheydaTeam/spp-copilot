<?php

declare(strict_types=1);

namespace Spp\Package;

final class DetachedSignatureVerifier
{
    private NativeSodiumPreflight $preflight;

    public function __construct(?NativeSodiumPreflight $preflight = null)
    {
        $this->preflight = $preflight ?? new NativeSodiumPreflight();
    }

    public function verify(string $signature, string $message, string $publicKey): bool
    {
        $this->preflight->assertSupported();
        if (strlen($signature) !== 64) {
            throw new InvalidSpbException(
                'SPP-PKG-SIGNATURE-LENGTH',
                'Detached Ed25519 signature must be exactly 64 bytes.',
            );
        }
        if (strlen($publicKey) !== 32) {
            throw new InvalidSpbException(
                'SPP-PKG-PUBLIC-KEY-LENGTH',
                'Ed25519 public key must be exactly 32 bytes.',
            );
        }
        try {
            return sodium_crypto_sign_verify_detached($signature, $message, $publicKey);
        } catch (\Throwable $exception) {
            throw new InvalidSpbException(
                'SPP-PKG-SIGNATURE-INVALID',
                'Detached Ed25519 signature verification failed.',
            );
        }
    }
}
