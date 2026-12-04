<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class ClassDeclaration extends IrNode
{
    /** @param list<IrNode> $members */
    public function __construct(
        SourceRange $range,
        public readonly string $name,
        public readonly ?string $extends,
        public readonly array $interfaces,
        public readonly array $members,
        public readonly bool $abstract,
        public readonly bool $final,
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return [
            'kind' => 'Class',
            'name' => $this->name,
            'extends' => $this->extends,
            'interfaces' => $this->interfaces,
            'members' => array_map(static fn (IrNode $node): array => $node->toArray(), $this->members),
            'abstract' => $this->abstract,
            'final' => $this->final,
        ];
    }
}
