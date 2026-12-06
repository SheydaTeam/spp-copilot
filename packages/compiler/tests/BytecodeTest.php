<?php

declare(strict_types=1);

namespace Spp\Tests;

use PHPUnit\Framework\TestCase;
use Spp\Compiler\Bytecode\BytecodeDisassembler;
use Spp\Compiler\Bytecode\BytecodeAssembler;
use Spp\Compiler\Bytecode\BytecodeClassDescriptor;
use Spp\Compiler\Bytecode\BytecodeFunction;
use Spp\Compiler\Bytecode\BytecodeGenerator;
use Spp\Compiler\Bytecode\BytecodeMethodDescriptor;
use Spp\Compiler\Bytecode\BytecodePropertyDescriptor;
use Spp\Compiler\Bytecode\BytecodeProgram;
use Spp\Compiler\Bytecode\ConstantEntry;
use Spp\Compiler\Bytecode\BytecodeVerifier;
use Spp\Compiler\Bytecode\ConstantPool;
use Spp\Compiler\Bytecode\InvalidBytecodeException;
use Spp\Compiler\Bytecode\OpcodeRegistry;
use Spp\Compiler\Bytecode\OperandCodec;
use Spp\Compiler\Compiler;

final class BytecodeTest extends TestCase
{
    public function testOpcodeRegistryUsesUniqueStableIdsAndMnemonics(): void
    {
        $registry = OpcodeRegistry::standard();
        $definitions = $registry->all();
        $ids = array_map(static fn ($definition): int => $definition->id, $definitions);
        $mnemonics = array_map(static fn ($definition): string => $definition->mnemonic, $definitions);

        self::assertCount(count(array_unique($ids)), $ids);
        self::assertCount(count(array_unique($mnemonics)), $mnemonics);
        self::assertSame('CONST', $registry->byId(0x01)->mnemonic);
        self::assertNull($registry->byId(0x15));
    }

    public function testUnsignedLeb128IsCanonicalAndBounded(): void
    {
        $codec = new OperandCodec();
        foreach ([0, 1, 127, 128, 16384, 0xffffffff] as $value) {
            $encoded = $codec->encodeUnsigned($value);
            $offset = 0;
            self::assertSame($value, $codec->decodeUnsigned($encoded, $offset));
            self::assertSame(strlen($encoded), $offset);
        }

        $offset = 0;
        $this->expectException(InvalidBytecodeException::class);
        $codec->decodeUnsigned("\x80\x00", $offset);
    }

    public function testUnsignedLeb128RejectsTruncationAndOverflow(): void
    {
        $codec = new OperandCodec();
        $offset = 0;
        try {
            $codec->decodeUnsigned("\x80", $offset);
            self::fail('Truncated operand should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-OPERAND-TRUNCATED', $exception->diagnosticCode);
        }

        $offset = 0;
        $this->expectException(InvalidBytecodeException::class);
        $codec->decodeUnsigned("\xff\xff\xff\xff\x1f", $offset);
    }

    public function testUnsignedLeb128RejectsOffsetsOutsideTheInput(): void
    {
        $codec = new OperandCodec();
        $offset = -1;

        $this->expectException(InvalidBytecodeException::class);
        $codec->decodeUnsigned("\x00", $offset);
    }

    public function testAssemblerRejectsLabelOperandsForNonBranchInstructions(): void
    {
        $assembler = new BytecodeAssembler();
        $label = $assembler->newLabel();
        $this->expectException(InvalidBytecodeException::class);
        $assembler->emit('CONST', [$label]);
        $assembler->mark($label);
        $assembler->emit('RETURN', [0]);

        $this->expectException(InvalidBytecodeException::class);
        $assembler->assemble();
    }

    public function testConstantPoolDeduplicatesByTypeWithoutMergingValues(): void
    {
        $pool = new ConstantPool();
        self::assertSame(0, $pool->intern(1));
        self::assertSame(0, $pool->intern(1));
        self::assertSame(1, $pool->intern('1'));
        self::assertSame(2, $pool->intern(true));
        self::assertCount(3, $pool->all());
    }

    public function testGeneratesDeterministicFunctionBytecodeAndDisassemblesIt(): void
    {
        $program = (new Compiler())->compileSource('/sample.php', <<<'PHP'
<?php
namespace Sample;
function sum(int $left, int $right): int {
    return $left + $right;
}
PHP);
        $generator = new BytecodeGenerator();
        $first = $generator->generate($program);
        $second = $generator->generate($program);
        (new BytecodeVerifier())->verify($first);

        self::assertSame($first->functions[0]->code, $second->functions[0]->code);
        self::assertSame(2, $first->functions[0]->localCount);
        self::assertStringContainsString('ADD', (new BytecodeDisassembler())->disassemble($first));
        self::assertStringContainsString('typing=weak', (new BytecodeDisassembler())->disassemble($first));
    }

    public function testEncodesCallSiteTypingModeExplicitly(): void
    {
        $program = (new Compiler())->compileSource('/strict.php', <<<'PHP'
<?php
declare(strict_types=1);
function target(int $value): int { return $value; }
function caller(): int { return target(4); }
PHP);
        $bytecode = (new BytecodeGenerator())->generate($program);
        $disassembly = (new BytecodeDisassembler())->disassemble($bytecode);

        self::assertStringContainsString('FUNCTION_CALL', $disassembly);
        self::assertStringContainsString('mode=strict', $disassembly);
    }

    public function testGeneratesLocalAssignmentAndInternalFunctionCall(): void
    {
        $program = (new Compiler())->compileSource('/calls.php', <<<'PHP'
<?php
function target(int $value): int { return $value; }
function caller(): int {
    $result = target(3);
    return $result;
}
PHP);
        $bytecode = (new BytecodeGenerator())->generate($program);
        $disassembly = (new BytecodeDisassembler())->disassemble($bytecode);

        self::assertStringContainsString('FUNCTION_CALL target argc=1 mode=weak', $disassembly);
        self::assertStringContainsString('LOCAL_SET 0', $disassembly);
        self::assertCount(2, $bytecode->functions);
    }

    public function testResolvesImportedFunctionSymbolsAcrossNamespaces(): void
    {
        $program = (new Compiler())->compileSource('/imports.php', <<<'PHP'
<?php
namespace Library {
    function normalize(int $value): int { return $value; }
}
namespace Consumer {
    use function Library\normalize as clean;
    function useImported(): int { return clean(5); }
}
PHP);
        $bytecode = (new BytecodeGenerator())->generate($program);
        $disassembly = (new BytecodeDisassembler())->disassemble($bytecode);

        self::assertStringContainsString('Library\\normalize', $disassembly);
        self::assertStringContainsString('FUNCTION_CALL Library\\normalize', $disassembly);
    }

    public function testFullyQualifiedCallsIgnoreNamespaceShadowing(): void
    {
        $program = (new Compiler())->compileSource('/qualified-calls.php', <<<'PHP'
<?php
namespace Vendor {
    function target(): int { return 1; }
}
namespace Caller\Vendor {
    function target(): int { return 2; }
}
namespace Caller {
    function invoke(): int { return \Vendor\target(); }
}
PHP);
        $bytecode = (new BytecodeGenerator())->generate($program);

        self::assertStringContainsString(
            'FUNCTION_CALL Vendor\\target argc=0 mode=weak',
            (new BytecodeDisassembler())->disassemble($bytecode),
        );
    }

    public function testNamespaceRelativeCallsResolveAgainstCurrentNamespace(): void
    {
        $program = (new Compiler())->compileSource('/relative-calls.php', <<<'PHP'
<?php
namespace Vendor {
    function target(): int { return 1; }
}
namespace Caller {
    function invoke(): int { return namespace\Vendor\target(); }
}
PHP);

        $this->expectException(\Spp\Compiler\CompilationException::class);
        (new BytecodeGenerator())->generate($program);
    }

    public function testGeneratesEveryApprovedBinaryOperation(): void
    {
        $operators = [
            '+' => 'ADD',
            '-' => 'SUB',
            '*' => 'MUL',
            '/' => 'DIV',
            '.' => 'CONCAT',
            '==' => 'EQ',
            '===' => 'IDENTICAL',
            '<' => 'LT',
        ];
        foreach ($operators as $operator => $mnemonic) {
            $program = (new Compiler())->compileSource('/operator.php', '<?php function operation($a, $b) { return $a ' . $operator . ' $b; }');
            $bytecode = (new BytecodeGenerator())->generate($program);
            self::assertStringContainsString($mnemonic, (new BytecodeDisassembler())->disassemble($bytecode), $operator);
        }
    }

    public function testGeneratesThrowInstruction(): void
    {
        $program = (new Compiler())->compileSource('/throw.php', '<?php function fail() { throw null; }');
        $bytecode = (new BytecodeGenerator())->generate($program);

        self::assertStringContainsString('THROW', (new BytecodeDisassembler())->disassemble($bytecode));
    }

    public function testDisassemblerIncludesSourceLocations(): void
    {
        $program = (new Compiler())->compileSource('/located.php', '<?php function located(): int { return 7; }');
        $bytecode = (new BytecodeGenerator())->generate($program);
        $disassembly = (new BytecodeDisassembler())->disassemble($bytecode);

        self::assertStringContainsString('/located.php:', $disassembly);
    }

    public function testDisassemblerHasStableGoldenOutput(): void
    {
        $program = (new Compiler())->compileSource('/golden.php', '<?php function tiny() { return 1; }');
        $bytecode = (new BytecodeGenerator())->generate($program);

        self::assertSame(
            "Function tiny symbol=0 locals=0 typing=weak source=/golden.php:1\n"
                . "0000: CONST #0 1 ; /golden.php:1\n"
                . "0002: RETURN 1 ; /golden.php:1",
            (new BytecodeDisassembler())->disassemble($bytecode),
        );
    }

    public function testVerifierRejectsStackUnderflow(): void
    {
        $program = (new BytecodeGenerator())->generate(
            (new Compiler())->compileSource('/empty.php', '<?php function emptyFunction(): void { return; }'),
        );
        $function = $program->functions[0];
        $function->code = "\x05\x12\x00";

        $this->expectException(InvalidBytecodeException::class);
        (new BytecodeVerifier())->verify($program);
        self::assertSame(2, count($target->parameters));
    }

    public function testVerifierRejectsFunctionCallWithWrongFixedArity(): void
    {
        $target = new BytecodeFunction(
            'target',
            0,
            [
                new \Spp\Compiler\Bytecode\BytecodeParameter('left', null, null),
                new \Spp\Compiler\Bytecode\BytecodeParameter('right', null, null),
            ],
            null,
            2,
            "\x12\x00",
            'weak',
            null,
            [],
        );
        $assembler = new BytecodeAssembler();
        $assembler->emit('CONST', [0]);
        $assembler->emit('FUNCTION_CALL', [0, 1, 0]);
        $assembler->emit('RETURN', [1]);
        $caller = new BytecodeFunction('caller', 1, [], null, 0, $assembler->assemble(), 'weak', null, []);
        $program = new BytecodeProgram(
            [new ConstantEntry('int', 1)],
            ['target', 'caller'],
            [$target, $caller],
        );

        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('Fixed-arity function call with one argument should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-CALL-ARITY', $exception->diagnosticCode);
        }
    }

    public function testVerifierAcceptsFixedArityAndRejectsOptionalVariadicOnlyWhereUnsupported(): void
    {
        $target = new BytecodeFunction(
            'target',
            0,
            [
                new \Spp\Compiler\Bytecode\BytecodeParameter('value', null, null),
                new \Spp\Compiler\Bytecode\BytecodeParameter('fallback', null, 0),
            ],
            null,
            2,
            "\x12\x00",
            'weak',
            null,
            [],
        );
        $assembler = new BytecodeAssembler();
        $assembler->emit('CONST', [0]);
        $assembler->emit('FUNCTION_CALL', [0, 1, 0]);
        $assembler->emit('RETURN', [1]);
        $caller = new BytecodeFunction('caller', 1, [], null, 1, $assembler->assemble(), 'weak', null, []);
        $program = new BytecodeProgram(
            [new ConstantEntry('int', 1)],
            ['target', 'caller'],
            [$target, $caller],
        );

        (new BytecodeVerifier())->verify($program);
        self::assertSame(2, count($target->parameters));
    }

    public function testVerifierRejectsOutOfRangeParameterDefaultConstants(): void
    {
        $function = new BytecodeFunction(
            'sample',
            0,
            [new \Spp\Compiler\Bytecode\BytecodeParameter('value', null, 2)],
            null,
            1,
            "\x01\x00\x12\x01",
            'weak',
            null,
            [],
        );
        $program = new BytecodeProgram([new ConstantEntry('int', 1)], ['sample'], [$function]);

        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('Out-of-range parameter default constant should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-PARAMETER-CONSTANT', $exception->diagnosticCode);
        }
    }

    public function testVerifierRejectsMalformedConstantPoolEntries(): void
    {
        $function = new BytecodeFunction('sample', 0, [], null, 0, "\x01\x00\x12\x01", 'weak', null, []);
        $program = new BytecodeProgram([new ConstantEntry('int', 'not-an-int')], ['sample'], [$function]);

        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('Malformed constant pool entry should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-CONSTANT-TYPE', $exception->diagnosticCode);
        }
    }

    public function testVerifierRejectsMalformedFunctionTypeDescriptors(): void
    {
        $function = new BytecodeFunction(
            'sample',
            0,
            [],
            ['kind' => 'Type', 'names' => [1], 'nullable' => false],
            0,
            "\x01\x00\x12\x01",
            'weak',
            null,
            [],
        );
        $program = new BytecodeProgram([new ConstantEntry('int', 1)], ['sample'], [$function]);

        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('Malformed type descriptor should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-FUNCTION-TYPE', $exception->diagnosticCode);
        }
    }

    public function testVerifierRejectsMethodCallWithoutMethodDescriptor(): void
    {
        $assembler = new BytecodeAssembler();
        $assembler->emit('CONST', [0]);
        $assembler->emit('METHOD_CALL', [1, 0, 0]);
        $assembler->emit('RETURN', [1]);
        $function = new BytecodeFunction('caller', 0, [], null, 0, $assembler->assemble(), 'weak', null, []);
        $program = new BytecodeProgram(
            [new ConstantEntry('null', null)],
            ['caller', 'missingMethod'],
            [$function],
        );

        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('Undescribed method target should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-METHOD-REFERENCE', $exception->diagnosticCode);
        }
    }

    public function testVerifierResolvesMethodFunctionIndexesAsDescriptorIndexes(): void
    {
        $function = new BytecodeFunction('Example::run', 3, [], null, 0, "\x01\x00\x12\x01", 'weak', null, []);
        $method = new BytecodeMethodDescriptor('run', 2, 0, 'public', false, false, false);
        $class = new BytecodeClassDescriptor('Example', 1, null, [], [], [$method], false, false);
        $program = new BytecodeProgram(
            [new ConstantEntry('int', 1)],
            ['unused', 'Example', 'Example::run', 'Example::run'],
            [$function],
            [$class],
        );

        (new BytecodeVerifier())->verify($program);
        self::assertSame(0, $program->classes[0]->methods[0]->functionIndex);
    }

    public function testGeneratesBranchTargetsAtInstructionBoundaries(): void
    {
        $program = (new Compiler())->compileSource('/branch.php', <<<'PHP'
<?php
function choose(bool $condition): int {
    if ($condition) {
        $result = 1;
    } else {
        $result = 2;
    }
    return $result;
}
PHP);
        $bytecode = (new BytecodeGenerator())->generate($program);
        (new BytecodeVerifier())->verify($bytecode);
        $disassembly = (new BytecodeDisassembler())->disassemble($bytecode);

        self::assertStringContainsString('JUMP_IF_FALSE ->', $disassembly);
        self::assertStringContainsString('JUMP ->', $disassembly);
    }

    public function testVerifierRejectsBranchIntoTheMiddleOfAnOperand(): void
    {
        $program = (new BytecodeGenerator())->generate(
            (new Compiler())->compileSource('/branch.php', '<?php function branch(): int { return 1; }'),
        );
        $program->functions[0]->code = "\x0e\x01\x01\x00\x12\x01";

        $this->expectException(InvalidBytecodeException::class);
        (new BytecodeVerifier())->verify($program);
    }

    public function testVerifierRejectsHaltInsideAFunction(): void
    {
        $function = new BytecodeFunction(
            'haltInside',
            0,
            [],
            null,
            0,
            "\x14",
            'weak',
            null,
            [],
        );
        $program = new BytecodeProgram([], ['haltInside'], [$function]);

        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('HALT inside a function descriptor should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-HALT-IN-FUNCTION', $exception->diagnosticCode);
        }
    }

    public function testVerifierRejectsUnknownOpcodeAndOutOfRangeConstant(): void
    {
        $program = (new BytecodeGenerator())->generate(
            (new Compiler())->compileSource('/bad-op.php', '<?php function badOp() { return 1; }'),
        );
        $program->functions[0]->code = "\xff";
        try {
            (new BytecodeVerifier())->verify($program);
            self::fail('Unknown opcode should be rejected.');
        } catch (InvalidBytecodeException $exception) {
            self::assertSame('SPP-BC-OPCODE-UNKNOWN', $exception->diagnosticCode);
        }

        $program->functions[0]->code = "\x01\x05\x12\x01";
        $this->expectException(InvalidBytecodeException::class);
        (new BytecodeVerifier())->verify($program);
    }

    public function testVerifierRejectsInconsistentStackHeightsAtBranchJoin(): void
    {
        $assembler = new BytecodeAssembler();
        $else = $assembler->newLabel();
        $end = $assembler->newLabel();
        $assembler->emit('CONST', [0]);
        $assembler->emit('DUP');
        $assembler->emitJump('JUMP_IF_FALSE', $else);
        $assembler->emit('POP');
        $assembler->emitJump('JUMP', $end);
        $assembler->mark($else);
        $assembler->emit('NOP');
        $assembler->mark($end);
        $assembler->emit('RETURN', [0]);
        $function = new BytecodeFunction('badJoin', 0, [], null, 0, $assembler->assemble(), 'weak', null, []);
        $program = new BytecodeProgram([new ConstantEntry('null', null)], ['badJoin'], [$function]);

        $this->expectException(InvalidBytecodeException::class);
        (new BytecodeVerifier())->verify($program);
    }

    public function testGeneratorRejectsClassExecutionUntilClassOpcodesAreApproved(): void
    {
        $program = (new Compiler())->compileSource('/class.php', '<?php class Example { public function run(): int { return 1; } }');

        $this->expectException(\Spp\Compiler\CompilationException::class);
        (new BytecodeGenerator())->generate($program);
    }

    public function testGeneratorValidatesIRBeforeBuildingBytecode(): void
    {
        $program = (new Compiler())->compileSource('/invalid-ir.php', '<?php function validName() { return 1; }');
        $program->modules[0]->declarations[0]->name = '';

        $this->expectException(\Spp\Compiler\CompilationException::class);
        (new BytecodeGenerator())->generate($program);
    }

    public function testGeneratorRejectsReadBeforeAssignment(): void
    {
        $program = (new Compiler())->compileSource('/uninitialized.php', '<?php function readFirst() { return $missing; }');

        $this->expectException(\Spp\Compiler\CompilationException::class);
        (new BytecodeGenerator())->generate($program);
    }

    public function testGeneratorRejectsExternalCallsWithoutNativeDescriptors(): void
    {
        $program = (new Compiler())->compileSource('/external.php', '<?php function callExternal() { return strlen("x"); }');

        $this->expectException(\Spp\Compiler\CompilationException::class);
        (new BytecodeGenerator())->generate($program);
    }

    public function testClassDescriptorModelCapturesDeclaredMetadata(): void
    {
        $class = new BytecodeClassDescriptor(
            'Example',
            0,
            null,
            [],
            [new BytecodePropertyDescriptor('value', ['kind' => 'Type', 'names' => ['int'], 'nullable' => false], 0, 'private', false, false)],
            [new BytecodeMethodDescriptor('run', 1, null, 'public', false, false, false)],
            false,
            true,
        );
        $program = new BytecodeProgram([new ConstantEntry('int', 1)], ['Example', 'Example::run'], [], [$class]);

        (new BytecodeVerifier())->verify($program);
        self::assertSame('Example', $program->classes[0]->name);
        self::assertSame('private', $program->classes[0]->properties[0]->visibility);
    }
}
