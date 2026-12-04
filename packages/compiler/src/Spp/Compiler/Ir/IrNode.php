<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

abstract class IrNode
{
    public function __construct(public readonly SourceRange $range)
    {
    }

    /** @return array<string, mixed> */
    abstract public function toArray(): array;
}
