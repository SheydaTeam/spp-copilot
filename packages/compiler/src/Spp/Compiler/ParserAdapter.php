<?php

declare(strict_types=1);

namespace Spp\Compiler;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\ParserFactory;

final class ParserAdapter
{
    /** @return list<Node> */
    public function parse(string $file, string $source): array
    {
        $parser = (new ParserFactory())->createForHostVersion();
        try {
            return $parser->parse($source) ?? [];
        } catch (Error $error) {
            $line = $error->getStartLine();
            $location = new SourceLocation($file, max(1, $line), 1);
            $range = new SourceRange($location, $location);
            throw new CompilationException([
                new Diagnostic(
                    'SPP-PARSE-001',
                    'ERROR',
                    'PHP syntax error: ' . $error->getRawMessage(),
                    $file,
                    $range,
                    'php.syntax',
                    'The source could not be parsed by nikic/PHP-Parser.',
                    'Fix the PHP syntax at the reported location.',
                ),
            ]);
        }
    }
}
