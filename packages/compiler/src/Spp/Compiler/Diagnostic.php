<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class Diagnostic
{
    public function __construct(
        public readonly string $code,
        public readonly string $severity,
        public readonly string $message,
        public readonly string $file,
        public readonly SourceRange $range,
        public readonly string $featureId,
        public readonly string $explanation,
        public readonly ?string $suggestedCorrection = null,
    ) {
    }
}
