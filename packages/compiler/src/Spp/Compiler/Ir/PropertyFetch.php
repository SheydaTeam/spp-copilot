<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class PropertyFetch extends IrNode
{
    public function __construct(SourceRange $range, public readonly IrNode $object, public readonly string $name)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'PropertyFetch', 'object' => $this->object->toArray(), 'name' => $this->name]; }
}
