<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class Call extends IrNode
{
    /** @param list<IrNode> $arguments */
    public function __construct(SourceRange $range, public string $kind, public string $name, public array $arguments, public ?IrNode $receiver = null)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'Call', 'callKind' => $this->kind, 'name' => $this->name, 'arguments' => array_map(static fn(IrNode $n): array => $n->toArray(), $this->arguments), 'receiver' => $this->receiver?->toArray()]; }
}
