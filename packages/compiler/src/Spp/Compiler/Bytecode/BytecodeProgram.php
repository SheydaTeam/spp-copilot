<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeProgram
{
    public function __construct(
        public array $constants,
        public array $symbols,
        public array $functions,
        public array $classes = [],
    ) {
    }
}
