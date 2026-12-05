<?php

declare(strict_types=1);

namespace Spp\Package;

final class SpbBuilder
{
    public function build(array $sections, string $keyId, PackageSignerInterface $signer): string
    {
        if (PHP_INT_SIZE !== 8) {
            throw new InvalidSpbException('SPP-PKG-ARCH-64', 'SPB package building requires 64-bit PHP.');
        }
        if (strlen($keyId) !== 16) {
            throw new InvalidSpbException('SPP-PKG-SIGN-KEY-ID', 'Ed25519 key ID must be exactly 16 bytes.');
        }

        $recognizedOrder = ['META', 'CONS', 'SYMB', 'CLAS', 'FUNC', 'CODE', 'EXCP', 'IMPT', 'SMAP'];
        $required = ['META', 'CONS', 'SYMB', 'CODE'];
        $known = [];
        $unknown = [];
        foreach ($sections as $type => $payload) {
            if (!is_string($type) || !preg_match('/\A[A-Z0-9_]{4}\z/', $type)) {
                throw new InvalidSpbException('SPP-PKG-SECTION-TYPE', 'Invalid SPB section type.');
            }
            if (!is_string($payload)) {
                throw new InvalidSpbException('SPP-PKG-PAYLOAD-TYPE', 'SPB section payload must be a string.');
            }
            if (strlen($payload) > 134217728) {
                throw new InvalidSpbException('SPP-PKG-SECTION-SIZE', 'SPB section exceeds 128 MiB.');
            }
            if (in_array($type, $recognizedOrder, true)) {
                $known[$type] = $payload;
            } else {
                $unknown[$type] = $payload;
            }
        }
        foreach ($required as $type) {
            if (!array_key_exists($type, $known)) {
                throw new InvalidSpbException('SPP-PKG-MISSING', 'Required SPB section is missing: ' . $type);
            }
        }
        $unknownTypes = array_keys($unknown);
        sort($unknownTypes, SORT_STRING);

        $ordered = [];
        foreach ($recognizedOrder as $type) {
            if (array_key_exists($type, $known)) {
                $ordered[$type] = $known[$type];
            }
        }
        foreach ($unknownTypes as $type) {
            $ordered[$type] = $unknown[$type];
        }

        $count = count($ordered) + 1;
        if ($count < 5 || $count > 32) {
            throw new InvalidSpbException('SPP-PKG-COUNT', 'SPB section count must be 5-32.');
        }

        $directoryEnd = 64 + ($count * 32);
        $previousEnd = $directoryEnd;
        $entries = [];
        $payloads = [];
        $index = 0;
        foreach ($ordered as $type => $payload) {
            $offset = $index === 0
                ? $directoryEnd
                : self::alignUp($previousEnd, 8);
            $length = strlen($payload);
            $flags = in_array($type, $recognizedOrder, true) ? 1 : 0;
            $entries[$type] = [
                'type' => $type,
                'flags' => $flags,
                'offset' => $offset,
                'length' => $length,
            ];
            $payloads[$type] = $payload;
            $previousEnd = $offset + $length;
            $index++;
        }

        $signOffset = self::alignUp($previousEnd, 8);
        $entries['SIGN'] = [
            'type' => 'SIGN',
            'flags' => 1,
            'offset' => $signOffset,
            'length' => 82,
        ];
        $packageSize = $signOffset + 82;
        if ($packageSize > 268435456) {
            throw new InvalidSpbException('SPP-PKG-SIZE', 'SPB package exceeds 256 MiB.');
        }

        $header = 'SPBPKG01'
            . pack('n', 1)
            . pack('n', 0)
            . pack('N', 64)
            . pack('N', 0)
            . pack('N', $count)
            . pack('N', 32)
            . self::u64be(64)
            . self::u64be($packageSize)
            . str_repeat("\x00", 20);

        $directory = '';
        $signingEntries = [];
        foreach ($entries as $type => $entry) {
            $directoryEntry = $type
                . pack('N', $entry['flags'])
                . self::u64be($entry['offset'])
                . self::u64be($entry['length'])
                . str_repeat("\x00", 8);
            $directory .= $directoryEntry;
            $signPayload = $type === 'SIGN'
                ? "\x00\x01" . $keyId . str_repeat("\x00", 64)
                : ($payloads[$type] ?? '');
            $signingEntries[] = [
                'type' => $type,
                'directoryEntry' => $directoryEntry,
                'payload' => $signPayload,
            ];
        }

        $transcript = CanonicalSigning::buildTranscript($header, $signingEntries);
        $signature = $signer->sign($transcript);
        $signPayload = SignEnvelope::encode($keyId, $signature);
        $payloads['SIGN'] = $signPayload;

        $body = '';
        $previousEnd = $directoryEnd;
        foreach ($entries as $type => $entry) {
            $offset = $entry['offset'];
            $body .= str_repeat("\x00", $offset - $previousEnd);
            $body .= $payloads[$type];
            $previousEnd = $offset + $entry['length'];
        }

        return $header . $directory . $body;
    }

    private static function alignUp(int $value, int $alignment): int
    {
        return $value + ((($alignment - ($value % $alignment)) % $alignment));
    }

    private static function u64be(int $value): string
    {
        return pack('N', 0) . pack('N', $value);
    }
}
