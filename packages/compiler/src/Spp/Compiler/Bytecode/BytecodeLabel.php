<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeLabel
{
    public function __construct(public string $name)
    {
    }
}
