<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class ImportDeclaration extends IrNode
{
    public function __construct(
        SourceRange $range,
        public string $kind,
        public string $name,
        public ?string $alias,
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return ['kind' => 'Import', 'importKind' => $this->kind, 'name' => $this->name, 'alias' => $this->alias];
    }
}
