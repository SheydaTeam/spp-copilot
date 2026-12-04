<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeParameter
{
    public function __construct(
        public string $name,
        public ?array $type,
        public ?int $defaultConstant,
    ) {
    }
}
