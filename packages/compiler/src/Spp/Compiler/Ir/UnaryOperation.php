<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class UnaryOperation extends IrNode
{
    public function __construct(SourceRange $range, public readonly string $operator, public readonly IrNode $operand)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'UnaryOperation', 'operator' => $this->operator, 'operand' => $this->operand->toArray()]; }
}
