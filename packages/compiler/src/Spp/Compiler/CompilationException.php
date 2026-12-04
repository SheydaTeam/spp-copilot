<?php

declare(strict_types=1);

namespace Spp\Compiler;

use RuntimeException;

final class CompilationException extends RuntimeException
{
    /** @param list<Diagnostic> $diagnostics */
    public function __construct(public readonly array $diagnostics)
    {
        $message = count($diagnostics) === 1
            ? $diagnostics[0]->message
            : count($diagnostics) . ' compilation diagnostics';
        parent::__construct($message);
    }
}
