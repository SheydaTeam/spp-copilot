<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class FunctionDeclaration extends IrNode
{
    /** @param list<Parameter> $parameters @param list<IrNode> $body */
    public function __construct(
        SourceRange $range,
        public readonly string $name,
        public readonly array $parameters,
        public readonly ?TypeDescriptor $returnType,
        public readonly array $body,
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return [
            'kind' => 'Function',
            'name' => $this->name,
            'parameters' => array_map(static fn (Parameter $parameter): array => $parameter->toArray(), $this->parameters),
            'returnType' => $this->returnType?->toArray(),
            'body' => array_map(static fn (IrNode $node): array => $node->toArray(), $this->body),
        ];
    }
}
