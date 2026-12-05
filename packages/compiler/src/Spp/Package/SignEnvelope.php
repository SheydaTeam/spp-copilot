<?php

declare(strict_types=1);

namespace Spp\Package;

final class SignEnvelope
{
    public static function encode(string $keyId, string $signature): string
    {
        if (strlen($keyId) !== 16) {
            throw new InvalidSpbException('SPP-PKG-SIGN-KEY-ID', 'Ed25519 key ID must be exactly 16 bytes.');
        }
        if (strlen($signature) !== 64) {
            throw new InvalidSpbException('SPP-PKG-SIGN-SIGNATURE', 'Ed25519 detached signature must be exactly 64 bytes.');
        }
        return "\x00\x01" . $keyId . $signature;
    }

    public static function decode(string $payload): array
    {
        if (strlen($payload) !== 82) {
            throw new InvalidSpbException('SPP-PKG-SIGN-SIZE', 'SIGN payload must be exactly 82 bytes.');
        }
        if (unpack('n', substr($payload, 0, 2))[1] !== 1) {
            throw new InvalidSpbException('SPP-PKG-SIGN-ALGORITHM', 'Unsupported SPB signing algorithm.');
        }
        return [
            'algorithmId' => 1,
            'keyId' => substr($payload, 2, 16),
            'signature' => substr($payload, 18, 64),
        ];
    }
}
