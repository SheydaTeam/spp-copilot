<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class OpcodeRegistry
{
    private array $byId = [];
    private array $byMnemonic = [];

    private function __construct()
    {
        $entries = [
            [0x00, 'NOP', [], 'next', '0 -> 0'],
            [0x01, 'CONST', ['uleb'], 'next', '0 -> 1'],
            [0x02, 'LOCAL_GET', ['uleb'], 'next', '0 -> 1'],
            [0x03, 'LOCAL_SET', ['uleb'], 'next', '1 -> 0'],
            [0x04, 'DUP', [], 'next', '1 -> 2'],
            [0x05, 'POP', [], 'next', '1 -> 0'],
            [0x06, 'ADD', [], 'next', '2 -> 1'],
            [0x07, 'SUB', [], 'next', '2 -> 1'],
            [0x08, 'MUL', [], 'next', '2 -> 1'],
            [0x09, 'DIV', [], 'next', '2 -> 1'],
            [0x0A, 'CONCAT', [], 'next', '2 -> 1'],
            [0x0B, 'EQ', ['u8'], 'next', '2 -> 1'],
            [0x0C, 'IDENTICAL', [], 'next', '2 -> 1'],
            [0x0D, 'LT', [], 'next', '2 -> 1'],
            [0x0E, 'JUMP', ['uleb'], 'jump', '0 -> 0'],
            [0x0F, 'JUMP_IF_FALSE', ['uleb'], 'conditional', '1 -> 0'],
            [0x10, 'FUNCTION_CALL', ['uleb', 'uleb', 'u8'], 'next', 'argc -> 1'],
            [0x11, 'METHOD_CALL', ['uleb', 'uleb', 'u8'], 'next', 'receiver + argc -> 1'],
            [0x12, 'RETURN', ['u8'], 'terminal', 'flag -> terminal'],
            [0x13, 'THROW', [], 'terminal', '1 -> terminal'],
            [0x14, 'HALT', [], 'terminal', '0 -> terminal'],
        ];

        foreach ($entries as [$id, $mnemonic, $operands, $flow, $stack]) {
            $definition = new OpcodeDefinition($id, $mnemonic, $operands, $flow, $stack);
            $this->byId[$id] = $definition;
            $this->byMnemonic[$mnemonic] = $definition;
        }
    }

    public static function standard(): self
    {
        return new self();
    }

    public function byId(int $id): ?OpcodeDefinition
    {
        return $this->byId[$id] ?? null;
    }

    public function byMnemonic(string $mnemonic): ?OpcodeDefinition
    {
        return $this->byMnemonic[$mnemonic] ?? null;
    }

    public function all(): array
    {
        return array_values($this->byId);
    }
}
