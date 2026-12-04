<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class ArrayLiteral extends IrNode
{
    /** @param list<array{key:?IrNode,value:IrNode}> $items */
    public function __construct(SourceRange $range, public readonly array $items)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'ArrayLiteral', 'items' => array_map(static fn(array $item): array => ['key' => $item['key']?->toArray(), 'value' => $item['value']->toArray()], $this->items)]; }
}
