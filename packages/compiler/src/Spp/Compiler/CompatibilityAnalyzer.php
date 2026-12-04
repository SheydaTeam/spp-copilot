<?php

declare(strict_types=1);

namespace Spp\Compiler;

use PhpParser\Node;

final class CompatibilityAnalyzer
{
    public function __construct(private FeatureRegistry $features)
    {
    }

    /** @param list<Node> $ast @return list<Diagnostic> */
    public function analyze(string $file, array $ast): array
    {
        $diagnostics = [];
        foreach ($ast as $node) {
            $this->visitNode($file, $node, $diagnostics);
        }
        return $diagnostics;
    }

    /** @param list<Diagnostic> $diagnostics */
    private function visitNode(string $file, Node $node, array &$diagnostics): void
    {
        $class = $node::class;
        $featureId = null;
        $message = null;

        if ($node instanceof Node\Stmt\Trait_) {
            $featureId = 'php.trait'; $message = 'Traits are unsupported in the initial IR.';
        } elseif ($node instanceof Node\Stmt\Enum_) {
            $featureId = 'php.enums'; $message = 'Enums are deferred.';
        } elseif ($node instanceof Node\Expr\Eval_) {
            $featureId = 'php.eval'; $message = 'eval() is forbidden.';
        } elseif ($node instanceof Node\Expr\ConstFetch
            && !in_array(strtolower($node->name->toString()), ['true', 'false', 'null'], true)) {
            $featureId = 'php.constant'; $message = 'Named constant lookups are not represented in executable IR.';
        } elseif ($node instanceof Node\Stmt\Const_ || $node instanceof Node\Stmt\ClassConst) {
            $featureId = 'php.constant'; $message = 'Named constant declarations are not yet represented in executable IR.';
        } elseif ($node instanceof Node\Expr\Yield_ || $node instanceof Node\Expr\YieldFrom) {
            $featureId = 'php.generators'; $message = 'Generators are deferred.';
        } elseif ($node instanceof Node\Stmt\Attribute || $node instanceof Node\AttributeGroup) {
            $featureId = 'php.attributes'; $message = 'Attributes are unsupported.';
        } elseif ($node instanceof Node\Expr\Closure || $node instanceof Node\Expr\ArrowFunction) {
            $featureId = 'php.closure'; $message = 'Closures are deferred until capture semantics are approved.';
        } elseif ($node instanceof Node\Expr\Variable && !is_string($node->name)) {
            $featureId = 'php.variable-variable'; $message = 'Variable-variable names are unsupported.';
        } elseif ($node instanceof Node\Param && $node->byRef) {
            $featureId = 'php.references'; $message = 'Reference parameters are unsupported.';
        } elseif ($node instanceof Node\Param && $node->variadic) {
            $featureId = 'php.references'; $message = 'Variadic parameters are deferred until array semantics are frozen.';
        } elseif ($node instanceof Node\Arg && ($node->name !== null || $node->unpack || $node->byRef)) {
            $featureId = 'php.call-arguments';
            $message = 'Named, unpacked, and reference call arguments are unsupported.';
        } elseif ($node instanceof Node\IntersectionType) {
            $featureId = 'php.intersection-type';
            $message = 'Intersection type semantics are unsupported.';
        } elseif ($node instanceof Node\ArrayItem && ($node->unpack || $node->byRef)) {
            $featureId = 'php.array-item-metadata';
            $message = 'Unpacked and by-reference array items are unsupported.';
        } elseif ($node instanceof Node\Stmt\Interface_) {
            $featureId = 'php.interface'; $message = 'Interfaces are deferred until method contracts are verified.';
        } elseif ($node instanceof Node\Stmt\TryCatch) {
            $featureId = 'php.exception'; $message = 'try/catch/finally is not supported by bytecode profile 1.0.';
        } elseif ($node instanceof Node\Expr\Match_) {
            $featureId = 'php.match'; $message = 'match expressions have no bytecode profile 1.0 lowering.';
        } elseif ($node instanceof Node\Stmt\For_
            || $node instanceof Node\Stmt\Foreach_
            || $node instanceof Node\Stmt\While_
            || $node instanceof Node\Stmt\Do_
            || $node instanceof Node\Stmt\Switch_
            || $node instanceof Node\Stmt\Break_
            || $node instanceof Node\Stmt\Continue_) {
            $featureId = 'php.control-flow';
            $message = 'Loop and switch control flow has no bytecode profile 1.0 lowering.';
        } elseif ($node instanceof Node\Stmt\Declare_) {
            foreach ($node->declares as $declare) {
                if ($declare->key->toString() === 'strict_types'
                    && (!$declare->value instanceof Node\Scalar\LNumber || !in_array($declare->value->value, [0, 1], true))) {
                    $featureId = 'php.strict-types';
                    $message = 'strict_types must be the literal integer 0 or 1.';
                    break;
                }
            }
        } elseif ($node instanceof Node\Expr\Include_) {
            $featureId = 'php.eval'; $message = 'Include and require source execution is forbidden.';
        } elseif ($node instanceof Node\Stmt\TraitUse) {
            $featureId = 'php.trait'; $message = 'Trait composition is unsupported.';
        } elseif ($node instanceof Node\Expr\FuncCall && !($node->name instanceof Node\Name)) {
            $featureId = 'php.dynamic-call'; $message = 'Dynamic function calls are unsupported.';
        } elseif ($node instanceof Node\Expr\MethodCall && $node->name instanceof Node\Expr) {
            $featureId = 'php.dynamic-call'; $message = 'Dynamic method calls are unsupported.';
        } elseif ($node instanceof Node\Expr\PropertyFetch && $node->name instanceof Node\Expr) {
            $featureId = 'php.dynamic-property'; $message = 'Dynamic property names are unsupported.';
        } elseif ($node instanceof Node\Expr\New_ && $node->class instanceof Node\Stmt\Class_) {
            $featureId = 'php.anonymous-class'; $message = 'Anonymous classes are unsupported.';
        } elseif ($node instanceof Node\Stmt && !$this->hasStatementLowering($node)) {
            $featureId = 'php.unlowered-node';
            $message = 'Statement has no explicit IR transformation: ' . $class;
        }

        if ($featureId !== null) {
            $feature = $this->features->get($featureId);
            $range = SourceRange::fromNode($file, $node);
            $diagnostics[] = new Diagnostic(
                'SPP-UNSUPPORTED-001',
                'ERROR',
                $message,
                $file,
                $range,
                $featureId,
                $feature?->semanticConstraints ?? 'This feature lacks a frozen semantic contract.',
                'Use a statically named construct or remove the unsupported feature.',
            );
        }

        foreach ($node->getSubNodeNames() as $name) {
            $value = $node->{$name};
            if ($value instanceof Node) {
                $this->visitNode($file, $value, $diagnostics);
            } elseif (is_array($value)) {
                foreach ($value as $child) {
                    if ($child instanceof Node) {
                        $this->visitNode($file, $child, $diagnostics);
                    }
                }
            }
        }
    }

    private function hasStatementLowering(Node\Stmt $node): bool
    {
        return $node instanceof Node\Stmt\Namespace_
            || $node instanceof Node\Stmt\Use_
            || $node instanceof Node\Stmt\GroupUse
            || $node instanceof Node\Stmt\Declare_
            || $node instanceof Node\Stmt\Function_
            || $node instanceof Node\Stmt\Class_
            || $node instanceof Node\Stmt\ClassMethod
            || $node instanceof Node\Stmt\Property
            || $node instanceof Node\Stmt\Expression
            || $node instanceof Node\Stmt\Return_
            || $node instanceof Node\Stmt\Throw_
            || $node instanceof Node\Stmt\If_
            || $node instanceof Node\Stmt\Else_;
    }
}
