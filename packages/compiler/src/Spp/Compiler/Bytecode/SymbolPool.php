<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class SymbolPool
{
    private array $symbols = [];
    private array $indexes = [];

    public function intern(string $symbol): int
    {
        $canonical = strtolower(ltrim($symbol, '\\'));
        if ($canonical === '') {
            throw new InvalidBytecodeException('SPP-BC-SYMBOL-EMPTY', 'Symbol name must not be empty.');
        }
        if (isset($this->indexes[$canonical])) {
            return $this->indexes[$canonical];
        }
        $index = count($this->symbols);
        $this->symbols[] = ltrim($symbol, '\\');
        $this->indexes[$canonical] = $index;
        return $index;
    }

    public function find(string $symbol): ?int
    {
        return $this->indexes[strtolower(ltrim($symbol, '\\'))] ?? null;
    }

    public function all(): array
    {
        return $this->symbols;
    }
}
