<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

use Spp\Compiler\CompilationException;
use Spp\Compiler\Diagnostic;
use Spp\Compiler\Ir\ArrayLiteral;
use Spp\Compiler\Ir\Assignment;
use Spp\Compiler\Ir\BinaryOperation;
use Spp\Compiler\Ir\Call;
use Spp\Compiler\Ir\ClassDeclaration;
use Spp\Compiler\Ir\FunctionDeclaration;
use Spp\Compiler\Ir\IfStatement;
use Spp\Compiler\Ir\IrNode;
use Spp\Compiler\Ir\Literal;
use Spp\Compiler\Ir\Module;
use Spp\Compiler\Ir\Parameter;
use Spp\Compiler\Ir\PropertyFetch;
use Spp\Compiler\Ir\ReturnStatement;
use Spp\Compiler\Ir\ThrowStatement;
use Spp\Compiler\Ir\UnaryOperation;
use Spp\Compiler\Ir\Variable;
use Spp\Compiler\Ir\Program;
use Spp\Compiler\IrValidator;

final class BytecodeGenerator
{
    public function generate(Program $program): BytecodeProgram
    {
        $irDiagnostics = (new IrValidator())->validate($program);
        if ($irDiagnostics !== []) {
            throw new CompilationException($irDiagnostics);
        }
        $symbolPool = new SymbolPool();
        $constantPool = new ConstantPool();
        $functions = [];
        $functionIndexes = [];
        $functionNames = [];

        foreach ($program->modules as $module) {
            foreach ($module->declarations as $declaration) {
                if ($declaration instanceof ClassDeclaration) {
                    $this->fail($declaration, 'SPP-CODEGEN-UNSUPPORTED-CLASS', 'Class execution is not included in bytecode profile 1.0.');
                }
                if (!$declaration instanceof FunctionDeclaration) {
                    $this->fail($declaration, 'SPP-CODEGEN-UNSUPPORTED-DECLARATION', 'Declaration has no bytecode profile 1.0 lowering.');
                }
                $name = $this->qualifiedName($module, $declaration->name);
                $canonical = strtolower($name);
                if (isset($functionNames[$canonical])) {
                    $this->fail($declaration, 'SPP-CODEGEN-DUPLICATE-SYMBOL', 'Duplicate function symbol: ' . $name . '.');
                }
                $functionNames[$canonical] = true;
                $functionIndexes[$canonical] = $symbolPool->intern($name);
                $functions[] = [$module, $declaration, $name, $functionIndexes[$canonical]];
            }
        }

        $bytecodeFunctions = [];
        foreach ($functions as [$module, $function, $name, $symbolIndex]) {
            $bytecodeFunctions[] = $this->generateFunction(
                $module,
                $function,
                $name,
                $symbolIndex,
                $functionIndexes,
                $symbolPool,
                $constantPool,
            );
        }

        $bytecodeProgram = new BytecodeProgram($constantPool->all(), $symbolPool->all(), $bytecodeFunctions);
        (new BytecodeVerifier())->verify($bytecodeProgram);
        return $bytecodeProgram;
    }

    private function generateFunction(
        Module $module,
        FunctionDeclaration $function,
        string $qualifiedName,
        int $symbolIndex,
        array $functionIndexes,
        SymbolPool $symbolPool,
        ConstantPool $constantPool,
    ): BytecodeFunction {
        $locals = [];
        $assigned = [];
        $parameters = [];
        foreach ($function->parameters as $parameter) {
            if (isset($locals[$parameter->name])) {
                $this->fail($parameter, 'SPP-CODEGEN-DUPLICATE-PARAMETER', 'Duplicate parameter name.');
            }
            $locals[$parameter->name] = count($locals);
            $assigned[$parameter->name] = true;
            $defaultConstant = null;
            if ($parameter->defaultValue !== null) {
                if (!$parameter->defaultValue instanceof Literal) {
                    $this->fail($parameter, 'SPP-CODEGEN-DEFAULT', 'Only scalar and null parameter defaults are supported.');
                }
                $defaultConstant = $constantPool->intern($parameter->defaultValue->value);
            }
            $parameters[] = new BytecodeParameter(
                $parameter->name,
                $parameter->type === null ? null : $parameter->type->toArray(),
                $defaultConstant,
            );
        }

        foreach ($function->body as $statement) {
            $this->collectAssignedLocals($statement, $locals);
        }

        $assembler = new BytecodeAssembler();
        $this->generateStatements(
            $function->body,
            $assembler,
            $locals,
            $assigned,
            $module,
            $functionIndexes,
            $symbolPool,
            $constantPool,
        );
        if (!$this->statementsTerminate($function->body)) {
            $assembler->emit('CONST', [$constantPool->intern(null)], $function->range);
            $assembler->emit('RETURN', [1], $function->range);
        }

        $assembled = $assembler->assembleWithSourceMap();
        return new BytecodeFunction(
            $qualifiedName,
            $symbolIndex,
            $parameters,
            $function->returnType === null ? null : $function->returnType->toArray(),
            count($locals),
            $assembled['code'],
            $module->typingMode,
            $function->range,
            $assembled['sourceMap'],
        );
    }

    private function generateStatements(
        array $statements,
        BytecodeAssembler $assembler,
        array $locals,
        array &$assigned,
        Module $module,
        array $functionIndexes,
        SymbolPool $symbolPool,
        ConstantPool $constantPool,
    ): void {
        $terminated = false;
        foreach ($statements as $statement) {
            if ($terminated) {
                $this->fail($statement, 'SPP-CODEGEN-UNREACHABLE', 'Unreachable statement cannot be silently omitted.');
            }
            $this->generateStatement(
                $statement,
                $assembler,
                $locals,
                $assigned,
                $module,
                $functionIndexes,
                $symbolPool,
                $constantPool,
            );
            $terminated = $this->statementTerminates($statement);
        }
    }

    private function statementsTerminate(array $statements): bool
    {
        return $statements !== [] && $this->statementTerminates($statements[count($statements) - 1]);
    }

    private function statementTerminates(IrNode $statement): bool
    {
        if ($statement instanceof ReturnStatement || $statement instanceof ThrowStatement) {
            return true;
        }
        return $statement instanceof IfStatement
            && $statement->elseBody !== []
            && $this->statementsTerminate($statement->body)
            && $this->statementsTerminate($statement->elseBody);
    }

    private function collectAssignedLocals(IrNode $node, array &$locals): void
    {
        if ($node instanceof Assignment) {
            if (!$node->target instanceof Variable) {
                $this->fail($node, 'SPP-CODEGEN-ASSIGNMENT-TARGET', 'Only local-variable assignment is supported.');
            }
            if (!isset($locals[$node->target->name])) {
                $locals[$node->target->name] = count($locals);
            }
            $this->collectAssignedLocals($node->value, $locals);
        } elseif ($node instanceof BinaryOperation) {
            $this->collectAssignedLocals($node->left, $locals);
            $this->collectAssignedLocals($node->right, $locals);
        } elseif ($node instanceof UnaryOperation) {
            $this->collectAssignedLocals($node->operand, $locals);
        } elseif ($node instanceof Call) {
            foreach ($node->arguments as $argument) $this->collectAssignedLocals($argument, $locals);
        } elseif ($node instanceof IfStatement) {
            $this->collectAssignedLocals($node->condition, $locals);
            foreach ($node->body as $child) $this->collectAssignedLocals($child, $locals);
            foreach ($node->elseBody as $child) $this->collectAssignedLocals($child, $locals);
        } elseif ($node instanceof ReturnStatement && $node->value !== null) {
            $this->collectAssignedLocals($node->value, $locals);
        } elseif ($node instanceof ThrowStatement) {
            $this->collectAssignedLocals($node->expression, $locals);
        } elseif ($node instanceof ArrayLiteral) {
            foreach ($node->items as $item) {
                if ($item['key'] !== null) $this->collectAssignedLocals($item['key'], $locals);
                $this->collectAssignedLocals($item['value'], $locals);
            }
        }
    }

    private function generateStatement(
        IrNode $node,
        BytecodeAssembler $assembler,
        array $locals,
        array &$assigned,
        Module $module,
        array $functionIndexes,
        SymbolPool $symbolPool,
        ConstantPool $constantPool,
    ): void {
        if ($node instanceof ReturnStatement) {
            if ($node->value === null) {
                $assembler->emit('RETURN', [0], $node->range);
            } else {
                $this->generateExpression($node->value, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
                $assembler->emit('RETURN', [1], $node->range);
            }
            return;
        }
        if ($node instanceof ThrowStatement) {
            $this->generateExpression($node->expression, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
            $assembler->emit('THROW', [], $node->range);
            return;
        }
        if ($node instanceof IfStatement) {
            $this->generateExpression($node->condition, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
            $elseLabel = $assembler->newLabel();
            $endLabel = $assembler->newLabel();
            $assembler->emitJump('JUMP_IF_FALSE', $elseLabel, $node->range);
            $before = $assigned;
            $thenAssigned = $before;
            $needsEndJump = !$this->statementsTerminate($node->body);
            $this->generateStatements($node->body, $assembler, $locals, $thenAssigned, $module, $functionIndexes, $symbolPool, $constantPool);
            if ($needsEndJump) {
                $assembler->emitJump('JUMP', $endLabel, $node->range);
            }
            $assembler->mark($elseLabel);
            $elseAssigned = $before;
            $this->generateStatements($node->elseBody, $assembler, $locals, $elseAssigned, $module, $functionIndexes, $symbolPool, $constantPool);
            if ($needsEndJump) {
                $assembler->mark($endLabel);
            }
            $assigned = array_intersect_key($thenAssigned, $elseAssigned);
            return;
        }

        $this->generateExpression($node, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
        $assembler->emit('POP', [], $node->range);
    }

    private function generateExpression(
        IrNode $node,
        BytecodeAssembler $assembler,
        array $locals,
        array &$assigned,
        Module $module,
        array $functionIndexes,
        SymbolPool $symbolPool,
        ConstantPool $constantPool,
    ): void {
        if ($node instanceof Literal) {
            if (is_array($node->value) && isset($node->value['constant'])) {
                $this->fail($node, 'SPP-CODEGEN-CONSTANT-UNRESOLVED', 'Named constants are not supported by bytecode profile 1.0.');
            }
            try {
                $assembler->emit('CONST', [$constantPool->intern($node->value)], $node->range);
            } catch (InvalidBytecodeException $exception) {
                $this->fail($node, $exception->diagnosticCode, $exception->getMessage());
            }
            return;
        }
        if ($node instanceof Variable) {
            if (!isset($locals[$node->name]) || !isset($assigned[$node->name])) {
                $this->fail($node, 'SPP-CODEGEN-UNDEFINED-LOCAL', 'Local variable may be read before assignment: $' . $node->name . '.');
            }
            $assembler->emit('LOCAL_GET', [$locals[$node->name]], $node->range);
            return;
        }
        if ($node instanceof Assignment) {
            if (!$node->target instanceof Variable || !isset($locals[$node->target->name])) {
                $this->fail($node, 'SPP-CODEGEN-ASSIGNMENT-TARGET', 'Only local-variable assignment is supported.');
            }
            $this->generateExpression($node->value, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
            $assembler->emit('DUP', [], $node->range);
            $assembler->emit('LOCAL_SET', [$locals[$node->target->name]], $node->range);
            $assigned[$node->target->name] = true;
            return;
        }
        if ($node instanceof BinaryOperation) {
            $this->generateExpression($node->left, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
            $this->generateExpression($node->right, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
            $opcodes = [
                '+' => 'ADD',
                '-' => 'SUB',
                '*' => 'MUL',
                '/' => 'DIV',
                '.' => 'CONCAT',
                '==' => 'EQ',
                '===' => 'IDENTICAL',
                '<' => 'LT',
            ];
            if (!isset($opcodes[$node->operator])) {
                $this->fail($node, 'SPP-CODEGEN-OPERATOR', 'Operator is not supported by bytecode profile 1.0: ' . $node->operator . '.');
            }
            if ($node->operator === '==') {
                $assembler->emit('EQ', [0], $node->range);
            } else {
                $assembler->emit($opcodes[$node->operator], [], $node->range);
            }
            return;
        }
        if ($node instanceof Call) {
            if ($node->kind !== 'function' || $node->receiver !== null) {
                $this->fail($node, 'SPP-CODEGEN-CALL-KIND', 'Only statically resolved function calls are supported by this code generator.');
            }
            $target = $this->resolveFunctionCall($module, $node->name, $functionIndexes);
            if ($target === null) {
                $this->fail($node, 'SPP-CODEGEN-UNRESOLVED-CALL', 'Function call is not a function in this compiled program: ' . $node->name . '. Native imports are deferred.');
            }
            foreach ($node->arguments as $argument) {
                $this->generateExpression($argument, $assembler, $locals, $assigned, $module, $functionIndexes, $symbolPool, $constantPool);
            }
            $assembler->emit('FUNCTION_CALL', [$target, count($node->arguments), $module->typingMode === 'strict' ? 1 : 0], $node->range);
            return;
        }

        if ($node instanceof PropertyFetch) {
            $this->fail($node, 'SPP-CODEGEN-PROPERTY', 'Property access has no executable profile 1.0 lowering.');
        }
        if ($node instanceof ArrayLiteral) {
            $this->fail($node, 'SPP-CODEGEN-ARRAY', 'Array instructions are not assigned in bytecode profile 1.0.');
        }
        if ($node instanceof UnaryOperation) {
            $this->fail($node, 'SPP-CODEGEN-UNARY', 'Unary operators are not assigned in bytecode profile 1.0.');
        }
        $this->fail($node, 'SPP-CODEGEN-IR-NODE', 'IR node has no bytecode profile 1.0 lowering: ' . $node::class . '.');
    }

    private function resolveFunctionCall(Module $module, string $name, array $functionIndexes): ?int
    {
        if (strpos($name, '\\') === 0) {
            return $functionIndexes[strtolower(substr($name, 1))] ?? null;
        }
        if (strpos($name, 'namespace\\') === 0) {
            $relativeName = substr($name, strlen('namespace\\'));
            $qualifiedName = $module->namespace === null
                ? $relativeName
                : $module->namespace . '\\' . $relativeName;
            return $functionIndexes[strtolower($qualifiedName)] ?? null;
        }

        foreach ($module->imports as $import) {
            if ($import->kind !== 'function') {
                continue;
            }
            $alias = $import->alias ?? basename(str_replace('\\', '/', $import->name));
            if (strcasecmp($alias, $name) === 0) {
                return $functionIndexes[strtolower($import->name)] ?? null;
            }
            if (stripos($name, $alias . '\\') === 0) {
                $importedName = $import->name . substr($name, strlen($alias));
                return $functionIndexes[strtolower($importedName)] ?? null;
            }
        }

        if (strpos($name, '\\') !== false) {
            $qualifiedName = $module->namespace === null ? $name : $module->namespace . '\\' . $name;
            return $functionIndexes[strtolower($qualifiedName)] ?? null;
        }

        if ($module->namespace !== null) {
            $candidate = strtolower($module->namespace . '\\' . $name);
            if (isset($functionIndexes[$candidate])) {
                return $functionIndexes[$candidate];
            }
        }
        return $functionIndexes[strtolower($name)] ?? null;
    }

    private function qualifiedName(Module $module, string $name): string
    {
        return $module->namespace === null || $module->namespace === ''
            ? $name
            : $module->namespace . '\\' . $name;
    }

    private function fail(IrNode $node, string $code, string $message): void
    {
        $range = $node->range;
        throw new CompilationException([
            new Diagnostic(
                $code,
                'ERROR',
                $message,
                $range->start->file,
                $range,
                'php.bytecode',
                'The IR construct is not covered by the approved bytecode profile.',
            ),
        ]);
    }
}
