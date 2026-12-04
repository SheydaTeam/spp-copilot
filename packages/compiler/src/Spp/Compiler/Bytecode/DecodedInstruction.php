<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class DecodedInstruction
{
    public function __construct(
        public int $offset,
        public int $length,
        public OpcodeDefinition $definition,
        public array $operands,
    ) {
    }
}
