<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class Parameter extends IrNode
{
    public function __construct(
        SourceRange $range,
        public readonly string $name,
        public readonly ?TypeDescriptor $type,
        public readonly ?IrNode $defaultValue,
        public readonly bool $byReference,
        public readonly bool $variadic,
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
