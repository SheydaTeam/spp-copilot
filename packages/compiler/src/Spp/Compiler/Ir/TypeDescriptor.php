<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class TypeDescriptor extends IrNode
{
    /** @param list<string> $names */
    public function __construct(SourceRange $range, public readonly array $names, public readonly bool $nullable)
    {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return ['kind' => 'Type', 'names' => $this->names, 'nullable' => $this->nullable];
    }
}
