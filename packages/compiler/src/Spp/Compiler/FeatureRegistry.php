<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class FeatureRegistry
{
    /** @var array<string, FeatureDefinition> */
    private array $features = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    public function get(string $id): ?FeatureDefinition
    {
        return $this->features[$id] ?? null;
    }

    /** @return array<string, FeatureDefinition> */
    public function all(): array
    {
        return $this->features;
    }

    public function register(FeatureDefinition $feature): void
    {
        $this->features[$feature->id] = $feature;
    }

    private function registerDefaults(): void
    {
        $features = [
            ['php.namespace', 'LIMITED', ['Stmt\Namespace_', 'Stmt\GroupUse', 'Stmt\Use'], 'Names and aliases resolve statically.'],
            ['php.function', 'LIMITED', ['Stmt\Function_', 'Expr\FuncCall'], 'Named calls only; dynamic callables are rejected.'],
            ['php.constant', 'LIMITED', ['Stmt\Const_', 'Expr\ConstFetch'], 'Only declared or bridged scalar constants are accepted.'],
            ['php.class', 'LIMITED', ['Stmt\Class_', 'Stmt\ClassMethod', 'Stmt\Property'], 'A conservative PHP object model; no trait composition.'],
            ['php.interface', 'DEFERRED', ['Stmt\Interface_'], 'No verified semantic lowering in this phase.'],
            ['php.trait', 'UNSUPPORTED', ['Stmt\Trait_', 'Stmt\TraitUse'], 'Trait composition is not representable by the initial IR.'],
            ['php.scalar-type', 'SUPPORTED', ['Identifier', 'NullableType', 'UnionType'], 'Only scalar types with explicitly tested runtime checks.'],
            ['php.array', 'LIMITED', ['Expr\Array_', 'Expr\ArrayDimFetch'], 'Key coercion and ordering follow the approved VM contract.'],
            ['php.control-flow', 'SUPPORTED', ['Stmt\If_', 'Stmt\For_', 'Stmt\Foreach_', 'Stmt\While_', 'Stmt\Do_', 'Stmt\Switch_'], 'Branches preserve source evaluation order.'],
            ['php.match', 'LIMITED', ['Expr\Match_'], 'Arms require a VM-contract match implementation.'],
            ['php.exception', 'LIMITED', ['Stmt\TryCatch', 'Stmt\Throw_', 'Stmt\Catch_', 'Stmt\Finally_'], 'Exception propagation is bounded and request-scoped.'],
            ['php.closure', 'DEFERRED', ['Expr\Closure', 'Expr\ArrowFunction'], 'Capture semantics are not frozen for Phase 1.'],
            ['php.references', 'UNSUPPORTED', ['Expr\Variable', 'Param\Variadic'], 'Reference aliasing is deferred.'],
            ['php.dynamic-call', 'UNSUPPORTED', ['Expr\FuncCall', 'Expr\MethodCall'], 'Variable callable targets are rejected.'],
            ['php.eval', 'UNSUPPORTED', ['Expr\Eval_', 'include/require'], 'Source or generated-source execution is forbidden.'],
            ['php.generators', 'DEFERRED', ['Stmt\ClassMethod', 'Stmt\Yield_', 'Expr\Yield_'], 'Generator suspension is deferred.'],
            ['php.enums', 'UNSUPPORTED', ['Stmt\Enum_'], 'Enum semantics are not implemented.'],
            ['php.attributes', 'UNSUPPORTED', ['Attribute', 'AttributeGroup'], 'Attribute semantics are not implemented.'],
            ['php.anonymous-class', 'UNSUPPORTED', ['Expr\New_', 'Stmt\Class_'], 'Anonymous class lowering is deferred.'],
            ['php.variable-variable', 'UNSUPPORTED', ['Expr\Variable'], 'Variable variable names are rejected.'],
            ['php.dynamic-property', 'UNSUPPORTED', ['Expr\PropertyFetch'], 'Dynamic member names are rejected.'],
            ['php.unlowered-node', 'UNSUPPORTED', ['Stmt'], 'Any AST statement without an explicit IR transformation is rejected.'],
        ];

        foreach ($features as [$id, $status, $syntax, $constraint]) {
            $this->register(new FeatureDefinition(
                $id,
                $status,
                $syntax,
                $constraint,
                ['8.0', '8.1', '8.2', '8.3', '8.4', '8.5'],
                $status === 'UNSUPPORTED' || $status === 'DEFERRED' ? [] : ['IR validator', 'source locations'],
                ['packages/compiler/tests'],
            ));
        }
    }
}
