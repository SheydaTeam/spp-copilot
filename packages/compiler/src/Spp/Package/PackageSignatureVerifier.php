<?php

declare(strict_types=1);

namespace Spp\Package;

final class PackageSignatureVerifier
{
    private NativeSodiumPreflight $preflight;
    private DetachedSignatureVerifier $detachedVerifier;

    public function __construct(
        ?NativeSodiumPreflight $preflight = null,
        ?DetachedSignatureVerifier $detachedVerifier = null,
    ) {
        $this->preflight = $preflight ?? new NativeSodiumPreflight();
        $this->detachedVerifier = $detachedVerifier
            ?? new DetachedSignatureVerifier($this->preflight);
    }

    public function verify(string $bytes, string $publicKey): bool
    {
        $container = (new PackageReader())->read($bytes);
        $this->preflight->assertSupported();

        $sectionRecords = $container->getSections();
        $entries = [];
        foreach ($sectionRecords as $section) {
            $directoryEntry = $section['type']
                . pack('N', $section['flags'])
                . self::u64be($section['offset'])
                . self::u64be($section['length'])
                . str_repeat("\x00", 8);
            $entries[] = [
                'type' => $section['type'],
                'directoryEntry' => $directoryEntry,
                'payload' => $section['payload'],
            ];
        }

        $signPayload = $container->getSection('SIGN');
        $decoded = SignEnvelope::decode($signPayload);
        $transcript = CanonicalSigning::buildTranscript(
            substr($bytes, 0, 64),
            $entries,
        );

        return $this->detachedVerifier->verify(
            $decoded['signature'],
            $transcript,
            $publicKey,
        );
    }

    private static function u64be(int $value): string
    {
        return pack('N', 0) . pack('N', $value);
    }
}
