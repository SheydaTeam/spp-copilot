<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class IfStatement extends IrNode
{
    /** @param list<IrNode> $body @param list<IrNode> $elseBody */
    public function __construct(SourceRange $range, public readonly IrNode $condition, public readonly array $body, public readonly array $elseBody)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'If', 'condition' => $this->condition->toArray(), 'body' => array_map(static fn(IrNode $n): array => $n->toArray(), $this->body), 'elseBody' => array_map(static fn(IrNode $n): array => $n->toArray(), $this->elseBody)]; }
}
