<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class Parameter extends IrNode
{
    public function __construct(
        SourceRange $range,
        public string $name,
        public ?TypeDescriptor $type,
        public ?IrNode $defaultValue,
        public bool $byReference,
        public bool $variadic,
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return [
            'kind' => 'Parameter',
            'name' => $this->name,
            'type' => $this->type?->toArray(),
            'default' => $this->defaultValue?->toArray(),
            'byReference' => $this->byReference,
            'variadic' => $this->variadic,
        ];
    }
}
