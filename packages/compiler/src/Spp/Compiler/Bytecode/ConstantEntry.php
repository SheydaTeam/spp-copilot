<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class ConstantEntry
{
    public function __construct(public string $type, public $value)
    {
    }

    public function key(): string
    {
        switch ($this->type) {
            case 'null':
                return 'null';
            case 'bool':
                return 'bool:' . ($this->value ? '1' : '0');
            case 'int':
                return 'int:' . (string) $this->value;
            case 'float':
                return 'float:' . bin2hex(pack('E', $this->value));
            case 'string':
                return 'string:' . bin2hex($this->value);
        }
        throw new InvalidBytecodeException('SPP-BC-CONSTANT-TYPE', 'Unsupported constant type.');
    }
}
