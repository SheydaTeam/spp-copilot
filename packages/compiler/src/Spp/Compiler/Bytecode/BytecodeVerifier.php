<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

final class BytecodeVerifier
{
    private InstructionDecoder $decoder;

    public function __construct(?InstructionDecoder $decoder = null)
    {
        $this->decoder = $decoder ?? new InstructionDecoder();
    }

    public function verify(BytecodeProgram $program): void
    {
        foreach ($program->constants as $constant) {
            if (!$constant instanceof ConstantEntry || !$this->isValidConstant($constant)) {
                $this->fail('SPP-BC-CONSTANT-TYPE', 'Constant pool entry type does not match its value.');
            }
        }

        $functionSymbols = [];
        $functionIndexes = [];
        $functionDescriptors = [];
        foreach ($program->functions as $functionIndex => $function) {
            if (!$function instanceof BytecodeFunction) {
                $this->fail('SPP-BC-FUNCTION-DESCRIPTOR', 'Function descriptor is invalid.');
            }
            if (!isset($program->symbols[$function->symbolIndex])) {
                $this->fail('SPP-BC-FUNCTION-SYMBOL', 'Function descriptor symbol index is out of range.');
            }
            if (strcasecmp($program->symbols[$function->symbolIndex], $function->name) !== 0) {
                $this->fail('SPP-BC-FUNCTION-SYMBOL', 'Function descriptor name does not match its symbol.');
            }
            if (isset($functionSymbols[$function->symbolIndex])) {
                $this->fail('SPP-BC-FUNCTION-DUPLICATE', 'Duplicate function descriptor symbol.');
            }
            $functionSymbols[$function->symbolIndex] = true;
            $functionIndexes[$functionIndex] = true;
            $functionDescriptors[$function->symbolIndex] = $function;
        }

        $methodSymbols = [];
        $methodDescriptors = [];
        foreach ($program->classes as $class) {
            if (!$class instanceof BytecodeClassDescriptor || !isset($program->symbols[$class->symbolIndex])) {
                $this->fail('SPP-BC-CLASS-DESCRIPTOR', 'Class descriptor has an invalid symbol reference.');
            }
            if ($class->parentSymbolIndex !== null && !isset($program->symbols[$class->parentSymbolIndex])) {
                $this->fail('SPP-BC-CLASS-PARENT', 'Class parent symbol is out of range.');
            }
            foreach ($class->interfaceSymbolIndexes as $interfaceIndex) {
                if (!isset($program->symbols[$interfaceIndex])) {
                    $this->fail('SPP-BC-CLASS-INTERFACE', 'Class interface symbol is out of range.');
                }
            }
            foreach ($class->properties as $property) {
                if (!$property instanceof BytecodePropertyDescriptor
                    || $property->name === ''
                    || !in_array($property->visibility, ['public', 'protected', 'private'], true)
                    || !$this->isValidTypeDescriptor($property->type)) {
                    $this->fail('SPP-BC-CLASS-PROPERTY', 'Class property descriptor is invalid.');
                }
                if ($property->defaultConstant !== null && !isset($program->constants[$property->defaultConstant])) {
                    $this->fail('SPP-BC-CLASS-CONSTANT', 'Class property default constant is out of range.');
                }
            }
            foreach ($class->methods as $method) {
                if (!$method instanceof BytecodeMethodDescriptor
                    || $method->name === ''
                    || !isset($program->symbols[$method->symbolIndex])
                    || !in_array($method->visibility, ['public', 'protected', 'private'], true)) {
                    $this->fail('SPP-BC-CLASS-METHOD', 'Class method descriptor is invalid.');
                }
                if ($method->functionIndex !== null && !isset($functionIndexes[$method->functionIndex])) {
                    $this->fail('SPP-BC-CLASS-METHOD-FUNCTION', 'Class method references an unknown function descriptor.');
                }
                $methodSymbols[$method->symbolIndex] = true;
                $methodDescriptors[$method->symbolIndex] = $method;
            }
        }

        foreach ($program->functions as $function) {
            $this->verifyFunction(
                $program,
                $function,
                $functionSymbols,
                $methodSymbols,
                $functionDescriptors,
                $methodDescriptors,
            );
        }
    }

    private function isValidConstant(ConstantEntry $constant): bool
    {
        switch ($constant->type) {
            case 'null':
                return $constant->value === null;
            case 'bool':
                return is_bool($constant->value);
            case 'int':
                return is_int($constant->value);
            case 'float':
                return is_float($constant->value);
            case 'string':
                return is_string($constant->value);
        }
        return false;
    }

    private function isValidTypeDescriptor(?array $type): bool
    {
        if ($type === null) {
            return true;
        }
        if (count($type) !== 3
            || !array_key_exists('kind', $type)
            || !array_key_exists('names', $type)
            || !array_key_exists('nullable', $type)
            || $type['kind'] !== 'Type'
            || !is_array($type['names'])
            || $type['names'] === []
            || !is_bool($type['nullable'])) {
            return false;
        }

        $expectedIndex = 0;
        foreach ($type['names'] as $index => $name) {
            if ($index !== $expectedIndex || !is_string($name) || $name === '') {
                return false;
            }
            $expectedIndex++;
        }
        return true;
    }

    private function verifyFunction(
        BytecodeProgram $program,
        BytecodeFunction $function,
        array $functionSymbols,
        array $methodSymbols,
        array $functionDescriptors,
        array $methodDescriptors,
    ): void
    {
        if ($function->localCount < count($function->parameters)) {
            $this->fail('SPP-BC-LOCALS', 'Declared local count is smaller than the parameter count.');
        }
        if (!in_array($function->typingMode, ['weak', 'strict'], true)) {
            $this->fail('SPP-BC-TYPING-MODE', 'Function typing mode must be weak or strict.');
        }
        if (!$this->isValidTypeDescriptor($function->returnType)) {
            $this->fail('SPP-BC-FUNCTION-TYPE', 'Function return type descriptor is invalid.');
        }
        foreach ($function->parameters as $parameter) {
            if (!$parameter instanceof BytecodeParameter || $parameter->name === '') {
                $this->fail('SPP-BC-PARAMETER-DESCRIPTOR', 'Function parameter descriptor is invalid.');
            }
            if (!$this->isValidTypeDescriptor($parameter->type)) {
                $this->fail('SPP-BC-FUNCTION-TYPE', 'Function parameter type descriptor is invalid.');
            }
            if ($parameter->defaultConstant !== null && !isset($program->constants[$parameter->defaultConstant])) {
                $this->fail('SPP-BC-PARAMETER-CONSTANT', 'Parameter default constant index is out of range.');
            }
        }
        $instructions = $this->decoder->decode($function->code);
        if ($instructions === []) {
            $this->fail('SPP-BC-CODE-EMPTY', 'Function code must not be empty.');
        }

        $byOffset = [];
        foreach ($instructions as $index => $instruction) {
            $byOffset[$instruction->offset] = $index;
            $this->verifyInstructionOperands(
                $program,
                $function,
                $instruction,
                $functionSymbols,
                $methodSymbols,
                $functionDescriptors,
                $methodDescriptors,
            );
        }
        foreach ($function->sourceMap as $sourceOffset => $range) {
            if (!isset($byOffset[$sourceOffset]) || !$range instanceof \Spp\Compiler\SourceRange) {
                $this->fail('SPP-BC-SOURCE-MAP', 'Source map entry is not attached to an instruction boundary.');
            }
        }

        foreach ($instructions as $instruction) {
            if ($instruction->definition->mnemonic === 'JUMP' || $instruction->definition->mnemonic === 'JUMP_IF_FALSE') {
                if (!isset($byOffset[$instruction->operands[0]])) {
                    $this->fail('SPP-BC-BRANCH-TARGET', 'Branch target is not an instruction boundary.');
                }
            }
        }

        $heights = [];
        $pending = [[$instructions[0]->offset, 0]];
        while ($pending !== []) {
            [$offset, $height] = array_pop($pending);
            if (isset($heights[$offset])) {
                if ($heights[$offset] !== $height) {
                    $this->fail('SPP-BC-STACK-JOIN', 'Control-flow paths reach an instruction with inconsistent stack heights.');
                }
                continue;
            }
            $heights[$offset] = $height;
            $instruction = $instructions[$byOffset[$offset]];
            $definition = $instruction->definition;
            $inputs = $definition->stackInputs($instruction->operands);
            if ($height < $inputs) {
                $this->fail('SPP-BC-STACK-UNDERFLOW', 'Operand stack underflow at byte offset ' . $offset . '.');
            }
            $nextHeight = $height - $inputs + $definition->stackOutputs($instruction->operands);
            $nextOffset = $instruction->offset + $instruction->length;

            if ($definition->controlFlow === 'terminal') {
                continue;
            }
            if ($definition->controlFlow === 'jump') {
                $pending[] = [$instruction->operands[0], $nextHeight];
                continue;
            }
            if ($definition->controlFlow === 'conditional') {
                $pending[] = [$instruction->operands[0], $nextHeight];
                if (!isset($byOffset[$nextOffset])) {
                    $this->fail('SPP-BC-FALLTHROUGH', 'Conditional instruction falls through past the function code.');
                }
                $pending[] = [$nextOffset, $nextHeight];
                continue;
            }
            if (!isset($byOffset[$nextOffset])) {
                $this->fail('SPP-BC-FALLTHROUGH', 'Reachable instruction falls through past the function code.');
            }
            $pending[] = [$nextOffset, $nextHeight];
        }
        if (count($heights) !== count($instructions)) {
            $this->fail('SPP-BC-UNREACHABLE', 'Unreachable bytecode instructions are not permitted.');
        }
    }

    private function verifyInstructionOperands(
        BytecodeProgram $program,
        BytecodeFunction $function,
        DecodedInstruction $instruction,
        array $functionSymbols,
        array $methodSymbols,
        array $functionDescriptors,
        array $methodDescriptors,
    ): void
    {
        $mnemonic = $instruction->definition->mnemonic;
        $operands = $instruction->operands;

        if ($mnemonic === 'CONST' && !isset($program->constants[$operands[0]])) {
            $this->fail('SPP-BC-CONSTANT-INDEX', 'Constant index is out of range.');
        }
        if (($mnemonic === 'LOCAL_GET' || $mnemonic === 'LOCAL_SET') && $operands[0] >= $function->localCount) {
            $this->fail('SPP-BC-LOCAL-INDEX', 'Local index is out of range.');
        }
        if ($mnemonic === 'EQ' && $operands[0] !== 0) {
            $this->fail('SPP-BC-EQ-MODE', 'EQ comparison mode is invalid.');
        }
        if ($mnemonic === 'FUNCTION_CALL' || $mnemonic === 'METHOD_CALL') {
            if (!isset($program->symbols[$operands[0]])) {
                $this->fail('SPP-BC-SYMBOL-INDEX', 'Call symbol index is out of range.');
            }
            if ($mnemonic === 'FUNCTION_CALL') {
                if (!isset($functionSymbols[$operands[0]])) {
                    $this->fail('SPP-BC-FUNCTION-REFERENCE', 'FUNCTION_CALL target has no function descriptor.');
                }
                $target = $functionDescriptors[$operands[0]] ?? null;
                if (!$target instanceof BytecodeFunction) {
                    $this->fail('SPP-BC-FUNCTION-REFERENCE', 'FUNCTION_CALL target descriptor is invalid.');
                }
                $this->validateCallArity($operands[1], $target->parameters, 'SPP-BC-CALL-ARITY');
            }
            if ($mnemonic === 'METHOD_CALL') {
                if (!isset($methodSymbols[$operands[0]]) || !isset($methodDescriptors[$operands[0]])) {
                    $this->fail('SPP-BC-METHOD-REFERENCE', 'METHOD_CALL target has no class method descriptor.');
                }
                $method = $methodDescriptors[$operands[0]];
                if ($method->functionIndex === null) {
                    $this->fail('SPP-BC-METHOD-REFERENCE', 'METHOD_CALL target has no executable function descriptor.');
                }
                $target = $program->functions[$method->functionIndex] ?? null;
                if (!$target instanceof BytecodeFunction) {
                    $this->fail('SPP-BC-METHOD-REFERENCE', 'METHOD_CALL target function descriptor is invalid.');
                }
                $this->validateCallArity($operands[1], $target->parameters, 'SPP-BC-CALL-ARITY');
            }
            if (!in_array($operands[2], [0, 1], true)) {
                $this->fail('SPP-BC-TYPING-MODE', 'Call-site typing mode must be weak (0) or strict (1).');
            }
        }
        if ($mnemonic === 'RETURN' && !in_array($operands[0], [0, 1], true)) {
            $this->fail('SPP-BC-RETURN-FLAG', 'RETURN value flag must be 0 or 1.');
        }
        if ($mnemonic === 'HALT') {
            $this->fail('SPP-BC-HALT-IN-FUNCTION', 'HALT is not valid inside a function descriptor.');
        }
    }

    private function validateCallArity(int $argc, array $parameters, string $diagnosticCode): void
    {
        $minimum = 0;
        $optionalStarted = false;
        foreach ($parameters as $index => $parameter) {
            if (!$parameter instanceof BytecodeParameter) {
                $this->fail('SPP-BC-PARAMETER-DESCRIPTOR', 'Parameter descriptor is invalid.');
            }
            if ($parameter->defaultConstant !== null) {
                $optionalStarted = true;
                continue;
            }
            if ($optionalStarted) {
                $this->fail(
                    'SPP-BC-PARAMETER-DEFAULT-ORDER',
                    'A required parameter may not follow an optional parameter.',
                );
            }
            $minimum++;
        }
        if ($argc < $minimum || $argc > count($parameters)) {
            $this->fail(
                $diagnosticCode,
                'Call argument count ' . $argc
                    . ' is outside descriptor arity ' . $minimum . '-' . count($parameters) . '.',
            );
        }
    }

    private function fail(string $code, string $message): void
    {
        throw new InvalidBytecodeException($code, $message);
    }
}
