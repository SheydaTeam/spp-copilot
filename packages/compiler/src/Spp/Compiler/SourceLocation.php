<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class SourceLocation
{
    public function __construct(
        public string $file,
        public int $line,
        public int $column,
    ) {
    }
}
