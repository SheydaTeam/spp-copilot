<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeMethodDescriptor
{
    public function __construct(
        public string $name,
        public int $symbolIndex,
        public ?int $functionIndex,
        public string $visibility,
        public bool $static,
        public bool $abstract,
        public bool $final,
    ) {
    }
}
