<?php

declare(strict_types=1);

namespace Spp\Compiler;

use RuntimeException;

final class CompilationException extends RuntimeException
{
    public array $diagnostics;

    /** @param list<Diagnostic> $diagnostics */
    public function __construct(array $diagnostics)
    {
        $this->diagnostics = $diagnostics;
        $message = count($diagnostics) === 1
            ? $diagnostics[0]->message
            : count($diagnostics) . ' compilation diagnostics';
        parent::__construct($message);
    }
}
