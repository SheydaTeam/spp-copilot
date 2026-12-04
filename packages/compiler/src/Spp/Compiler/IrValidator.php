<?php

declare(strict_types=1);

namespace Spp\Compiler;

use Spp\Compiler\Ir\Assignment;
use Spp\Compiler\Ir\BinaryOperation;
use Spp\Compiler\Ir\Call;
use Spp\Compiler\Ir\ClassDeclaration;
use Spp\Compiler\Ir\FunctionDeclaration;
use Spp\Compiler\Ir\IrNode;
use Spp\Compiler\Ir\Literal;
use Spp\Compiler\Ir\MethodDeclaration;
use Spp\Compiler\Ir\Parameter;
use Spp\Compiler\Ir\Program;
use Spp\Compiler\Ir\PropertyDeclaration;
use Spp\Compiler\Ir\PropertyFetch;
use Spp\Compiler\Ir\ReturnStatement;
use Spp\Compiler\Ir\TypeDescriptor;
use Spp\Compiler\Ir\Variable;

final class IrValidator
{
    /** @return list<Diagnostic> */
    public function validate(Program $program): array
    {
        $diagnostics = [];
        foreach ($program->modules as $module) {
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
        } elseif ($node instanceof Assignment) {
            $this->validateNode($node->target, $diagnostics);
            $this->validateNode($node->value, $diagnostics);
        } elseif ($node instanceof BinaryOperation) {
            $this->validateNode($node->left, $diagnostics);
            $this->validateNode($node->right, $diagnostics);
        } elseif ($node instanceof Call) {
            foreach ($node->arguments as $argument) $this->validateNode($argument, $diagnostics);
            if ($node->receiver !== null) $this->validateNode($node->receiver, $diagnostics);
        } elseif ($node instanceof ReturnStatement && $node->value !== null) {
            $this->validateNode($node->value, $diagnostics);
        } elseif ($node instanceof PropertyFetch) {
            $this->validateNode($node->object, $diagnostics);
        } elseif ($node instanceof Literal || $node instanceof Variable || $node instanceof TypeDescriptor) {
            // Leaf nodes are valid after field checks.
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
