<?php
declare(strict_types=1);
namespace Spp\Compiler\Ir;
use Spp\Compiler\SourceRange;
final class PropertyFetch extends IrNode
{
    public function __construct(SourceRange $range, public IrNode $object, public string $name)
    { parent::__construct($range); }
    public function toArray(): array
    { return ['kind' => 'PropertyFetch', 'object' => $this->object->toArray(), 'name' => $this->name]; }
}
