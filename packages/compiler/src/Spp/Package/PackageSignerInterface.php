<?php

declare(strict_types=1);

namespace Spp\Package;

interface PackageSignerInterface
{
    public function sign(string $transcript): string;
}
