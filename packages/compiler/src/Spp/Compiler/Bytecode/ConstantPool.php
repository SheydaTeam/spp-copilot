<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class ConstantPool
{
    private array $entries = [];
    private array $indexes = [];

    public function intern($value): int
    {
        if (!is_null($value) && !is_bool($value) && !is_int($value) && !is_float($value) && !is_string($value)) {
            throw new InvalidBytecodeException('SPP-BC-CONSTANT-TYPE', 'Only scalar and null constants are supported.');
        }
        $type = is_null($value) ? 'null' : (is_bool($value) ? 'bool' : (is_int($value) ? 'int' : (is_float($value) ? 'float' : 'string')));
        $entry = new ConstantEntry($type, $value);
        $key = $entry->key();
        if (isset($this->indexes[$key])) {
            return $this->indexes[$key];
        }
        $index = count($this->entries);
        $this->entries[] = $entry;
        $this->indexes[$key] = $index;
        return $index;
    }

    public function all(): array
    {
        return $this->entries;
    }
}
