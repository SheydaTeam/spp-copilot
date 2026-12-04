<?php

declare(strict_types=1);

namespace Spp\Compiler\Ir;

use Spp\Compiler\SourceRange;

final class Module extends IrNode
{
    /** @param list<ImportDeclaration> $imports @param list<IrNode> $declarations */
    public function __construct(
        SourceRange $range,
        public readonly ?string $namespace,
        public readonly array $imports,
        public readonly array $declarations,
        public readonly string $typingMode = 'weak',
    ) {
        parent::__construct($range);
    }

    public function toArray(): array
    {
        return [
            'kind' => 'Module',
            'namespace' => $this->namespace,
            'typingMode' => $this->typingMode,
            'imports' => array_map(static fn (ImportDeclaration $import): array => $import->toArray(), $this->imports),
            'declarations' => array_map(static fn (IrNode $node): array => $node->toArray(), $this->declarations),
        ];
    }
}
