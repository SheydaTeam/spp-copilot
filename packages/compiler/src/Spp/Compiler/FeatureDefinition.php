<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class FeatureDefinition
{
    public function __construct(
        public string $id,
        public string $status,
        public array $syntaxForms,
        public string $semanticConstraints,
        public array $phpVersions,
        public array $implementationDependencies,
        public array $testReferences,
    ) {
    }
}
