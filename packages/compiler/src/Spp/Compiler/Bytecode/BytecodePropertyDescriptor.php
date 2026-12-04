<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodePropertyDescriptor
{
    public function __construct(
        public string $name,
        public ?array $type,
        public ?int $defaultConstant,
        public string $visibility,
        public bool $static,
        public bool $readonly,
    ) {
    }
}
