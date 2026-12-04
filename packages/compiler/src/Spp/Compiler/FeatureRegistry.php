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
            ['php.constant', 'UNSUPPORTED', ['Stmt\Const_', 'Expr\ConstFetch'], 'Named constant declarations and lookups do not yet have executable IR semantics.'],
            ['php.class', 'LIMITED', ['Stmt\Class_', 'Stmt\ClassMethod', 'Stmt\Property'], 'A conservative PHP object model; no trait composition.'],
            ['php.interface', 'DEFERRED', ['Stmt\Interface_'], 'No verified semantic lowering in this phase.'],
            ['php.trait', 'UNSUPPORTED', ['Stmt\Trait_', 'Stmt\TraitUse'], 'Trait composition is not representable by the initial IR.'],
            ['php.scalar-type', 'LIMITED', ['Identifier', 'NullableType', 'UnionType'], 'Type descriptors are preserved; VM enforcement is not implemented.'],
            ['php.intersection-type', 'UNSUPPORTED', ['IntersectionType'], 'Intersection type semantics are deferred.'],
            ['php.strict-types', 'LIMITED', ['Declare_'], 'Only literal values 0 and 1 are valid; source-unit mode is carried into IR and call-site bytecode.'],
            ['php.array', 'LIMITED', ['Expr\Array_'], 'Array nodes are represented in IR, but profile 1.0 has no array opcodes.'],
            ['php.control-flow', 'LIMITED', ['Stmt\If_', 'Stmt\Else_'], 'Only conditional branches have IR and profile 1.0 code generation.'],
            ['php.match', 'DEFERRED', ['Expr\Match_'], 'Match arms have no profile 1.0 lowering.'],
            ['php.exception', 'LIMITED', ['Stmt\Throw_', 'Expr\Throw_'], 'Throw has a profile 1.0 opcode; try/catch/finally do not.'],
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
            ['php.call-arguments', 'UNSUPPORTED', ['Arg'], 'Named, unpacked, and reference arguments are rejected until represented by IR.'],
            ['php.array-item-metadata', 'UNSUPPORTED', ['ArrayItem'], 'Unpacking and by-reference array items are rejected until represented by IR.'],
            ['php.module-initializer', 'UNSUPPORTED', ['Stmt\Expression'], 'Top-level executable statements require a module initializer contract.'],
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
