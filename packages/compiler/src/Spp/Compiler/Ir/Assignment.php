<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class Assignment extends IrNode
{
    public function __construct(SourceRange $range, public readonly IrNode $target, public readonly IrNode $value)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'Assignment', 'target' => $this->target->toArray(), 'value' => $this->value->toArray()]; }
}
