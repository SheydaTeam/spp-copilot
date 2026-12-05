<?php

declare(strict_types=1);

namespace Spp\Package;

final class CanonicalSigning
{
    public static function buildTranscript(string $header, array $entries): string
    {
        if (strlen($header) !== 64) {
            throw new InvalidSpbException('SPP-PKG-HEADER-SIZE', 'Canonical signing header must be exactly 64 bytes.');
        }
        $count = count($entries);
        if ($count < 5 || $count > 32) {
            throw new InvalidSpbException('SPP-PKG-COUNT', 'Canonical signing section count must be 5-32.');
        }

        $transcript = "SPBPKG01-MANIFEST-V1\x00" . $header . pack('N', $count);
        $seenSign = false;
        foreach ($entries as $index => $entry) {
            if (!isset($entry['type'], $entry['directoryEntry'], $entry['payload'])) {
                throw new InvalidSpbException('SPP-PKG-SIGN-ENTRY', 'Canonical signing entry is incomplete.');
            }
            if (strlen($entry['directoryEntry']) !== 32) {
                throw new InvalidSpbException('SPP-PKG-DIRECTORY-SIZE', 'Canonical signing directory entry must be 32 bytes.');
            }
            if ($entry['type'] === 'SIGN') {
                if ($index !== $count - 1) {
                    throw new InvalidSpbException('SPP-PKG-SIGN-ORDER', 'SIGN must be the final canonical signing entry.');
                }
                if (strlen($entry['payload']) !== 82) {
                    throw new InvalidSpbException('SPP-PKG-SIGN-SIZE', 'SIGN payload must be exactly 82 bytes.');
                }
                $transcript .= $entry['directoryEntry'] . substr($entry['payload'], 0, 18);
                $seenSign = true;
                continue;
            }
            if ($seenSign) {
                throw new InvalidSpbException('SPP-PKG-SIGN-ORDER', 'No section may follow SIGN.');
            }
            $transcript .= $entry['directoryEntry'] . hash('sha256', $entry['payload'], true);
        }
        if (!$seenSign) {
            throw new InvalidSpbException('SPP-PKG-MISSING', 'Canonical signing transcript requires SIGN.');
        }
        return $transcript;
    }
}
