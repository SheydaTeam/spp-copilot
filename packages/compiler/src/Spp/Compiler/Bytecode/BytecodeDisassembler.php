<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeDisassembler
{
    private InstructionDecoder $decoder;

    public function __construct(?InstructionDecoder $decoder = null)
    {
        $this->decoder = $decoder ?? new InstructionDecoder();
    }

    public function disassemble(BytecodeProgram $program): string
    {
        $lines = [];
        foreach ($program->functions as $function) {
            $source = $function->sourceRange === null
                ? ''
                : ' source=' . $function->sourceRange->start->file . ':' . $function->sourceRange->start->line;
            $lines[] = 'Function ' . $function->name
                . ' symbol=' . $function->symbolIndex
                . ' locals=' . $function->localCount
                . ' typing=' . $function->typingMode
                . $source;
            foreach ($this->decoder->decode($function->code) as $instruction) {
                $location = isset($function->sourceMap[$instruction->offset])
                    ? ' ; ' . $function->sourceMap[$instruction->offset]->start->file . ':' . $function->sourceMap[$instruction->offset]->start->line
                    : '';
                $lines[] = sprintf('%04d: %s%s', $instruction->offset, $this->formatInstruction($program, $instruction), $location);
            }
        }
        return implode("\n", $lines);
    }

    private function formatInstruction(BytecodeProgram $program, DecodedInstruction $instruction): string
    {
        $mnemonic = $instruction->definition->mnemonic;
        $operands = $instruction->operands;
        if ($mnemonic === 'CONST' && isset($program->constants[$operands[0]])) {
            $constant = $program->constants[$operands[0]];
            return $mnemonic . ' #' . $operands[0] . ' ' . var_export($constant->value, true);
        }
        if (($mnemonic === 'FUNCTION_CALL' || $mnemonic === 'METHOD_CALL') && isset($program->symbols[$operands[0]])) {
            return $mnemonic . ' ' . $program->symbols[$operands[0]]
                . ' argc=' . $operands[1]
                . ' mode=' . ($operands[2] === 1 ? 'strict' : 'weak');
        }
        if ($mnemonic === 'JUMP' || $mnemonic === 'JUMP_IF_FALSE') {
            return $mnemonic . ' -> ' . $operands[0];
        }
        return $mnemonic . ($operands === [] ? '' : ' ' . implode(', ', $operands));
    }
}
