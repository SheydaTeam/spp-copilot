<?php

declare(strict_types=1);

namespace Spp\Package;

use RuntimeException;

final class SpbSectionNotFoundException extends RuntimeException
{
    private string $sectionType;

    public function __construct(string $sectionType)
    {
        parent::__construct('SPB section not found: ' . $sectionType);
        $this->sectionType = $sectionType;
    }

    public function getSectionType(): string
    {
        return $this->sectionType;
    }
}
