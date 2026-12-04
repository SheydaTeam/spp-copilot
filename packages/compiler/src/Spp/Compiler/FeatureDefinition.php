<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class FeatureDefinition
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly array $syntaxForms,
        public readonly string $semanticConstraints,
        public readonly array $phpVersions,
        public readonly array $implementationDependencies,
        public readonly array $testReferences,
    ) {
    }
}
