<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class Diagnostic
{
    public function __construct(
        public string $code,
        public string $severity,
        public string $message,
        public string $file,
        public SourceRange $range,
        public string $featureId,
        public string $explanation,
        public ?string $suggestedCorrection = null,
    ) {
    }
}
