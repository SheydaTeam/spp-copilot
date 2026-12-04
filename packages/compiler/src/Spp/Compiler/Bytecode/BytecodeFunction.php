<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

use Spp\Compiler\SourceRange;

final class BytecodeFunction
{
    public function __construct(
        public string $name,
        public int $symbolIndex,
        public array $parameters,
        public ?array $returnType,
        public int $localCount,
        public string $code,
        public string $typingMode,
        public ?SourceRange $sourceRange,
        public array $sourceMap,
    ) {
    }
}
