<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class Literal extends IrNode
{
    public function __construct(SourceRange $range, public readonly mixed $value)
    {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return ['kind' => 'Literal', 'value' => $this->value];
    }
}
