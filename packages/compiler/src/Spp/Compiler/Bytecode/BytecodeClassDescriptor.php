<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeClassDescriptor
{
    public function __construct(
        public string $name,
        public int $symbolIndex,
        public ?int $parentSymbolIndex,
        public array $interfaceSymbolIndexes,
        public array $properties,
        public array $methods,
        public bool $abstract,
        public bool $final,
    ) {
    }
}
