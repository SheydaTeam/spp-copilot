<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class Program extends IrNode
{
    /** @param list<Module> $modules */
    public function __construct(SourceRange $range, public readonly array $modules)
    {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return ['kind' => 'Program', 'modules' => array_map(
            static fn (Module $module): array => $module->toArray(),
            $this->modules,
        )];
    }
}
