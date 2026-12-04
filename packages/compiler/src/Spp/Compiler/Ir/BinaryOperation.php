<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class BinaryOperation extends IrNode
{
    public function __construct(SourceRange $range, public readonly string $operator, public readonly IrNode $left, public readonly IrNode $right)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'BinaryOperation', 'operator' => $this->operator, 'left' => $this->left->toArray(), 'right' => $this->right->toArray()]; }
}
