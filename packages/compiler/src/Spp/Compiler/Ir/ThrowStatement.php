<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class ThrowStatement extends IrNode
{
    public function __construct(SourceRange $range, public readonly IrNode $expression)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'Throw', 'expression' => $this->expression->toArray()]; }
}
