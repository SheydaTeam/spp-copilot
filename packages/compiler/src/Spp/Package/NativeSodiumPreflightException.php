<?php

declare(strict_types=1);

namespace Spp\Package;

use RuntimeException;

final class NativeSodiumPreflightException extends RuntimeException
{
    private string $diagnosticCode;

    public function __construct(string $diagnosticCode, string $message)
    {
        parent::__construct($message);
        $this->diagnosticCode = $diagnosticCode;
    }

    public function getDiagnosticCode(): string
    {
        return $this->diagnosticCode;
    }
}
