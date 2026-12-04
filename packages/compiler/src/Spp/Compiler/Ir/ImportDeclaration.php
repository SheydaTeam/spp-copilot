<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class ImportDeclaration extends IrNode
{
    public function __construct(
        SourceRange $range,
        public readonly string $kind,
        public readonly string $name,
        public readonly ?string $alias,
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return ['kind' => 'Import', 'importKind' => $this->kind, 'name' => $this->name, 'alias' => $this->alias];
    }
}
