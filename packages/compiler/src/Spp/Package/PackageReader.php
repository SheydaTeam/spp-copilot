<?php

declare(strict_types=1);

namespace Spp\Package;

final class PackageReader
{
    public function read(string $bytes): SpbContainer
    {
        return SpbContainer::parse($bytes);
    }
}
