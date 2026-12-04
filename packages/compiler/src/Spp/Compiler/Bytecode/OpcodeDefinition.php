<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class OpcodeDefinition
{
    public function __construct(
        public int $id,
        public string $mnemonic,
        public array $operandTypes,
        public string $controlFlow,
        public string $stackDescription,
    ) {
    }

    public function stackInputs(array $operands): int
    {
        if ($this->mnemonic === 'FUNCTION_CALL') {
            return $operands[1];
        }
        if ($this->mnemonic === 'METHOD_CALL') {
            return $operands[1] + 1;
        }
        if ($this->mnemonic === 'RETURN') {
            return $operands[0];
        }
        return match ($this->mnemonic) {
            'CONST', 'LOCAL_GET' => 0,
            'DUP', 'POP', 'LOCAL_SET', 'JUMP_IF_FALSE', 'THROW' => 1,
            'ADD', 'SUB', 'MUL', 'DIV', 'CONCAT', 'EQ', 'IDENTICAL', 'LT' => 2,
            default => 0,
        };
    }

    public function stackOutputs(array $operands): int
    {
        if ($this->mnemonic === 'RETURN' || $this->mnemonic === 'THROW' || $this->mnemonic === 'HALT') {
            return 0;
        }
        if ($this->mnemonic === 'LOCAL_SET' || $this->mnemonic === 'POP' || $this->mnemonic === 'JUMP_IF_FALSE') {
            return 0;
        }
        if ($this->mnemonic === 'DUP') {
            return 2;
        }
        if ($this->mnemonic === 'FUNCTION_CALL' || $this->mnemonic === 'METHOD_CALL') {
            return 1;
        }
        if (in_array($this->mnemonic, ['CONST', 'LOCAL_GET'], true)) {
            return 1;
        }
        if (in_array($this->mnemonic, ['ADD', 'SUB', 'MUL', 'DIV', 'CONCAT', 'EQ', 'IDENTICAL', 'LT'], true)) {
            return 1;
        }
        return 0;
    }
}
