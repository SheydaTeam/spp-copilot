<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class SourceLocation
{
    public function __construct(
        public readonly string $file,
        public readonly int $line,
        public readonly int $column,
    ) {
    }
}
