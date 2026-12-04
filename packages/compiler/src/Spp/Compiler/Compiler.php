<?php

declare(strict_types=1);

namespace Spp\Compiler;

use Spp\Compiler\Ir\Program;

final class Compiler
{
    private ParserAdapter $parser;
    private CompatibilityAnalyzer $analyzer;
    private AstToIrTransformer $transformer;
    private IrValidator $validator;

    public function __construct(?FeatureRegistry $registry = null)
    {
        $registry ??= new FeatureRegistry();
        $this->parser = new ParserAdapter();
        $this->analyzer = new CompatibilityAnalyzer($registry);
        $this->transformer = new AstToIrTransformer();
        $this->validator = new IrValidator();
    }

    public function compileSource(string $file, string $source): Program
    {
        $ast = $this->parser->parse($file, $source);
        $diagnostics = $this->analyzer->analyze($file, $ast);
        if ($diagnostics !== []) {
            throw new CompilationException($diagnostics);
        }
        $program = $this->transformer->transform($file, $ast);
        $validationDiagnostics = $this->validator->validate($program);
        if ($validationDiagnostics !== []) {
            throw new CompilationException($validationDiagnostics);
        }
        return $program;
    }

    public function compileFile(string $file): Program
    {
        $source = @file_get_contents($file);
        if ($source === false) {
            $range = new SourceRange(new SourceLocation($file, 1, 1), new SourceLocation($file, 1, 1));
            throw new CompilationException([
                new Diagnostic(
                    'SPP-SOURCE-001',
                    'ERROR',
                    'Unable to read source file.',
                    $file,
                    $range,
                    'php.source',
                    'The compiler requires a readable local PHP source file.',
                    'Check file permissions and path.',
                ),
            ]);
        }
        return $this->compileSource($file, $source);
    }
}
