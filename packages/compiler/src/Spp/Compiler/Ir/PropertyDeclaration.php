<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class PropertyDeclaration extends IrNode
{
    public function __construct(
        SourceRange $range,
        public string $name,
        public ?TypeDescriptor $type,
        public ?IrNode $defaultValue,
        public string $visibility,
        public bool $static,
        public bool $readonly,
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
