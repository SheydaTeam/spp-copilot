<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class Call extends IrNode
{
    /** @param list<IrNode> $arguments */
    public function __construct(SourceRange $range, public readonly string $kind, public readonly string $name, public readonly array $arguments, public readonly ?IrNode $receiver = null)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'Call', 'callKind' => $this->kind, 'name' => $this->name, 'arguments' => array_map(static fn(IrNode $n): array => $n->toArray(), $this->arguments), 'receiver' => $this->receiver?->toArray()]; }
}
