<?php

declare(strict_types=1);

namespace Spp\Compiler;

use Spp\Compiler\Ir\Assignment;
use Spp\Compiler\Ir\ArrayLiteral;
use Spp\Compiler\Ir\BinaryOperation;
use Spp\Compiler\Ir\Call;
use Spp\Compiler\Ir\ClassDeclaration;
use Spp\Compiler\Ir\FunctionDeclaration;
use Spp\Compiler\Ir\IfStatement;
use Spp\Compiler\Ir\ImportDeclaration;
use Spp\Compiler\Ir\IrNode;
use Spp\Compiler\Ir\Literal;
use Spp\Compiler\Ir\MethodDeclaration;
use Spp\Compiler\Ir\Module;
use Spp\Compiler\Ir\Parameter;
use Spp\Compiler\Ir\Program;
use Spp\Compiler\Ir\PropertyDeclaration;
use Spp\Compiler\Ir\PropertyFetch;
use Spp\Compiler\Ir\ReturnStatement;
use Spp\Compiler\Ir\ThrowStatement;
use Spp\Compiler\Ir\TypeDescriptor;
use Spp\Compiler\Ir\UnaryOperation;
use Spp\Compiler\Ir\Variable;

final class IrValidator
{
    /** @return list<Diagnostic> */
    public function validate(Program $program): array
    {
        $diagnostics = [];
        foreach ($program->modules as $module) {
            if ($module->typingMode !== 'weak' && $module->typingMode !== 'strict') {
                $this->invalid($module, 'Module typing mode must be weak or strict.', 'php.typing-mode', $diagnostics);
            }
            foreach ($module->imports as $import) {
                $this->validateNode($import, $diagnostics);
            }
            foreach ($module->declarations as $declaration) {
                $this->validateNode($declaration, $diagnostics);
            }
        }
        return $diagnostics;
    }

    /** @param list<Diagnostic> $diagnostics */
    private function validateNode(IrNode $node, array &$diagnostics): void
    {
        if ($node instanceof FunctionDeclaration) {
            if ($node->name === '') $this->invalid($node, 'Function name is empty.', 'php.function', $diagnostics);
            foreach ($node->parameters as $parameter) $this->validateNode($parameter, $diagnostics);
            foreach ($node->body as $child) $this->validateNode($child, $diagnostics);
        } elseif ($node instanceof ClassDeclaration) {
            if ($node->name === '') $this->invalid($node, 'Class name is empty.', 'php.class', $diagnostics);
            foreach ($node->members as $member) $this->validateNode($member, $diagnostics);
        } elseif ($node instanceof MethodDeclaration) {
            if ($node->name === '') $this->invalid($node, 'Method name is empty.', 'php.class', $diagnostics);
            foreach ($node->parameters as $parameter) $this->validateNode($parameter, $diagnostics);
            foreach ($node->body as $child) $this->validateNode($child, $diagnostics);
        } elseif ($node instanceof PropertyDeclaration) {
            if ($node->name === '') $this->invalid($node, 'Property name is empty.', 'php.class', $diagnostics);
        } elseif ($node instanceof Parameter) {
            if ($node->name === '') $this->invalid($node, 'Parameter name is empty.', 'php.function', $diagnostics);
            if ($node->byReference || $node->variadic) $this->invalid($node, 'Reference and variadic parameters are not supported.', 'php.function', $diagnostics);
            if ($node->type !== null) $this->validateNode($node->type, $diagnostics);
            if ($node->defaultValue !== null) $this->validateNode($node->defaultValue, $diagnostics);
        } elseif ($node instanceof ImportDeclaration) {
            if ($node->name === '') $this->invalid($node, 'Import name is empty.', 'php.namespace', $diagnostics);
        } elseif ($node instanceof Assignment) {
            if (!$node->target instanceof Variable) $this->invalid($node, 'Only local-variable assignment is supported.', 'php.assignment', $diagnostics);
            $this->validateNode($node->target, $diagnostics);
            $this->validateNode($node->value, $diagnostics);
        } elseif ($node instanceof BinaryOperation) {
            $this->validateNode($node->left, $diagnostics);
            $this->validateNode($node->right, $diagnostics);
        } elseif ($node instanceof UnaryOperation) {
            $this->validateNode($node->operand, $diagnostics);
        } elseif ($node instanceof Call) {
            if ($node->name === '' || !in_array($node->kind, ['function', 'method'], true)) $this->invalid($node, 'Call must have a static name and valid call kind.', 'php.call', $diagnostics);
            foreach ($node->arguments as $argument) $this->validateNode($argument, $diagnostics);
            if ($node->receiver !== null) $this->validateNode($node->receiver, $diagnostics);
        } elseif ($node instanceof ArrayLiteral) {
            foreach ($node->items as $item) {
                if (!isset($item['value']) || !$item['value'] instanceof IrNode) {
                    $this->invalid($node, 'Array item must have an IR value.', 'php.array', $diagnostics);
                    continue;
                }
                if ($item['key'] !== null) $this->validateNode($item['key'], $diagnostics);
                $this->validateNode($item['value'], $diagnostics);
            }
        } elseif ($node instanceof IfStatement) {
            $this->validateNode($node->condition, $diagnostics);
            foreach ($node->body as $child) $this->validateNode($child, $diagnostics);
            foreach ($node->elseBody as $child) $this->validateNode($child, $diagnostics);
        } elseif ($node instanceof ReturnStatement) {
            if ($node->value !== null) $this->validateNode($node->value, $diagnostics);
        } elseif ($node instanceof ThrowStatement) {
            $this->validateNode($node->expression, $diagnostics);
        } elseif ($node instanceof PropertyFetch) {
            $this->validateNode($node->object, $diagnostics);
        } elseif ($node instanceof TypeDescriptor) {
            if ($node->names === []) $this->invalid($node, 'Type descriptor must contain at least one type name.', 'php.type', $diagnostics);
        } elseif ($node instanceof Variable) {
            if ($node->name === '') $this->invalid($node, 'Variable name is empty.', 'php.variable', $diagnostics);
        } elseif ($node instanceof Literal) {
            // Leaf nodes are valid after field checks.
        } else {
            $this->invalid($node, 'IR node type is not registered with the validator: ' . $node::class . '.', 'php.ir', $diagnostics);
        }
    }

    /** @param list<Diagnostic> $diagnostics */
    private function invalid(IrNode $node, string $message, string $featureId, array &$diagnostics): void
    {
        $file = $node->range->start->file;
        $diagnostics[] = new Diagnostic(
            'SPP-IR-VALIDATION-001',
            'ERROR',
            $message,
            $file,
            $node->range,
            $featureId,
            'The parser-independent IR rejected an invalid declaration.',
        );
    }
}
