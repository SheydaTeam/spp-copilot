<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class PropertyDeclaration extends IrNode
{
    public function __construct(
        SourceRange $range,
        public readonly string $name,
        public readonly ?TypeDescriptor $type,
        public readonly ?IrNode $defaultValue,
        public readonly string $visibility,
        public readonly bool $static,
        public readonly bool $readonly,
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return [
            'kind' => 'Property',
            'name' => $this->name,
            'type' => $this->type?->toArray(),
            'default' => $this->defaultValue?->toArray(),
            'visibility' => $this->visibility,
            'static' => $this->static,
            'readonly' => $this->readonly,
        ];
    }
}
