<?php

declare(strict_types=1);

namespace Spp\Compiler;

final class SourceRange
{
    public function __construct(
        public readonly SourceLocation $start,
        public readonly SourceLocation $end,
    ) {
    }

    public static function fromNode(string $file, object $node): self
    {
        $startLine = method_exists($node, 'getStartLine') ? $node->getStartLine() : 1;
        $endLine = method_exists($node, 'getEndLine') ? $node->getEndLine() : $startLine;
        $startFilePos = method_exists($node, 'getStartFilePos') ? $node->getStartFilePos() : 0;
        $startColumn = max(1, $startFilePos >= 0 ? $startFilePos : 1);

        return new self(
            new SourceLocation($file, max(1, $startLine), $startColumn),
            new SourceLocation($file, max(1, $endLine), $startColumn),
        );
    }
}
