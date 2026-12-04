<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

use Spp\Compiler\SourceRange;

final class BytecodeAssembler
{
    private array $items = [];
    private int $labelCounter = 0;
    private OpcodeRegistry $registry;
    private OperandCodec $codec;

    public function __construct(?OpcodeRegistry $registry = null, ?OperandCodec $codec = null)
    {
        $this->registry = $registry ?? OpcodeRegistry::standard();
        $this->codec = $codec ?? new OperandCodec();
    }

    public function newLabel(): BytecodeLabel
    {
        return new BytecodeLabel('L' . $this->labelCounter++);
    }

    public function mark(BytecodeLabel $label): void
    {
        $this->items[] = ['label' => $label->name];
    }

    public function emit(string $mnemonic, array $operands = [], ?SourceRange $sourceRange = null): void
    {
        $definition = $this->registry->byMnemonic($mnemonic);
        if ($definition === null) {
            throw new InvalidBytecodeException('SPP-BC-OPCODE-UNKNOWN', 'Cannot assemble unknown opcode ' . $mnemonic . '.');
        }
        if (count($operands) !== count($definition->operandTypes)) {
            throw new InvalidBytecodeException('SPP-BC-OPERAND-COUNT', 'Incorrect operand count for ' . $mnemonic . '.');
        }
        foreach ($definition->operandTypes as $index => $type) {
            $operand = $operands[$index];
            $labelAllowed = $index === 0
                && $type === 'uleb'
                && in_array($mnemonic, ['JUMP', 'JUMP_IF_FALSE'], true);
            if ($operand instanceof BytecodeLabel) {
                if (!$labelAllowed) {
                    throw new InvalidBytecodeException('SPP-BC-OPERAND-TYPE', 'Labels are valid only as branch targets.');
                }
            } elseif ($type === 'uleb') {
                if (!is_int($operand)) {
                    throw new InvalidBytecodeException('SPP-BC-OPERAND-TYPE', 'Expected integer operand.');
                }
            } elseif ($type === 'u8') {
                if (!is_int($operand)) {
                    throw new InvalidBytecodeException('SPP-BC-OPERAND-TYPE', 'Expected integer operand.');
                }
                if ($operand < 0 || $operand > 255) {
                    throw new InvalidBytecodeException('SPP-BC-OPERAND-RANGE', 'One-byte operand is outside the valid range.');
                }
            } else {
                throw new InvalidBytecodeException('SPP-BC-OPERAND-TYPE', 'Unknown operand type ' . $type . '.');
            }
        }
        $this->items[] = ['definition' => $definition, 'operands' => $operands, 'sourceRange' => $sourceRange];
    }

    public function emitJump(string $mnemonic, BytecodeLabel $target, ?SourceRange $sourceRange = null): void
    {
        if (!in_array($mnemonic, ['JUMP', 'JUMP_IF_FALSE'], true)) {
            throw new InvalidBytecodeException('SPP-BC-BRANCH-OPCODE', 'Label operand requires a branch opcode.');
        }
        $this->emit($mnemonic, [$target], $sourceRange);
    }

    public function assemble(): string
    {
        return $this->assembleWithSourceMap()['code'];
    }

    public function assembleWithSourceMap(): array
    {
        $labelOffsets = [];
        $previousSizes = [];
        $converged = false;

        for ($pass = 0; $pass < 16; $pass++) {
            $nextLabels = [];
            $nextSizes = [];
            $offset = 0;
            foreach ($this->items as $index => $item) {
                if (isset($item['label'])) {
                    if (isset($nextLabels[$item['label']])) {
                        throw new InvalidBytecodeException('SPP-BC-LABEL-DUPLICATE', 'Duplicate label ' . $item['label'] . '.');
                    }
                    $nextLabels[$item['label']] = $offset;
                    continue;
                }
                $size = 1;
                foreach ($item['definition']->operandTypes as $operandIndex => $type) {
                    if ($type === 'u8') {
                        $size++;
                    } else {
                        $operand = $item['operands'][$operandIndex];
                        if ($operand instanceof BytecodeLabel) {
                            $operand = $labelOffsets[$operand->name] ?? 0;
                        }
                        if (!is_int($operand)) {
                            throw new InvalidBytecodeException('SPP-BC-OPERAND-TYPE', 'Expected integer operand.');
                        }
                        $size += strlen($this->codec->encodeUnsigned($operand));
                    }
                }
                $nextSizes[$index] = $size;
                $offset += $size;
            }

            if ($nextLabels === $labelOffsets && $nextSizes === $previousSizes) {
                $converged = true;
                $labelOffsets = $nextLabels;
                break;
            }
            $labelOffsets = $nextLabels;
            $previousSizes = $nextSizes;
        }

        if (!$converged) {
            throw new InvalidBytecodeException('SPP-BC-LABEL-RESOLUTION', 'Branch label resolution did not converge.');
        }

        $code = '';
        $sourceMap = [];
        foreach ($this->items as $item) {
            if (isset($item['label'])) {
                continue;
            }
            $definition = $item['definition'];
            $instructionOffset = strlen($code);
            if ($item['sourceRange'] !== null) {
                $sourceMap[$instructionOffset] = $item['sourceRange'];
            }
            $code .= chr($definition->id);
            foreach ($definition->operandTypes as $operandIndex => $type) {
                $operand = $item['operands'][$operandIndex];
                if ($operand instanceof BytecodeLabel) {
                    if (!isset($labelOffsets[$operand->name])) {
                        throw new InvalidBytecodeException('SPP-BC-LABEL-MISSING', 'Unresolved branch label ' . $operand->name . '.');
                    }
                    $operand = $labelOffsets[$operand->name];
                }
                if ($type === 'uleb') {
                    if (!is_int($operand)) {
                        throw new InvalidBytecodeException('SPP-BC-OPERAND-TYPE', 'Expected integer operand.');
                    }
                    $code .= $this->codec->encodeUnsigned($operand);
                } elseif ($type === 'u8') {
                    if (!is_int($operand) || $operand < 0 || $operand > 255) {
                        throw new InvalidBytecodeException('SPP-BC-OPERAND-RANGE', 'One-byte operand is outside the valid range.');
                    }
                    $code .= chr($operand);
                }
            }
        }
        return ['code' => $code, 'sourceMap' => $sourceMap];
    }
}
