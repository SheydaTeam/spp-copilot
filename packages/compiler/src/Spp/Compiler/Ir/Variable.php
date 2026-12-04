<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class Variable extends IrNode
{
    public function __construct(SourceRange $range, public readonly string $name)
    {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return ['kind' => 'Variable', 'name' => $this->name];
    }
}
