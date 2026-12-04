<?php

declare(strict_types=1);

namespace Spp\Compiler\Bytecode;

use RuntimeException;

final class InvalidBytecodeException extends RuntimeException
{
    public string $diagnosticCode;

    public function __construct(string $diagnosticCode, string $message)
    {
        $this->diagnosticCode = $diagnosticCode;
        parent::__construct($message);
    }
}
