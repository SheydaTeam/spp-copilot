<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class InstructionDecoder
{
    private OpcodeRegistry $registry;
    private OperandCodec $codec;

    public function __construct(?OpcodeRegistry $registry = null, ?OperandCodec $codec = null)
    {
        $this->registry = $registry ?? OpcodeRegistry::standard();
        $this->codec = $codec ?? new OperandCodec();
    }

    public function decode(string $code): array
    {
        $instructions = [];
        $offset = 0;
        $length = strlen($code);
        while ($offset < $length) {
            $start = $offset;
            $id = ord($code[$offset++]);
            $definition = $this->registry->byId($id);
            if ($definition === null) {
                throw new InvalidBytecodeException('SPP-BC-OPCODE-UNKNOWN', 'Unknown or reserved opcode ID ' . $id . '.');
            }
            $operands = [];
            foreach ($definition->operandTypes as $type) {
                if ($type === 'uleb') {
                    $operands[] = $this->codec->decodeUnsigned($code, $offset);
                } elseif ($type === 'u8') {
                    if ($offset >= $length) {
                        throw new InvalidBytecodeException('SPP-BC-OPERAND-TRUNCATED', 'Truncated one-byte operand.');
                    }
                    $operands[] = ord($code[$offset++]);
                }
            }
            $instructions[] = new DecodedInstruction($start, $offset - $start, $definition, $operands);
        }
        return $instructions;
    }
}
