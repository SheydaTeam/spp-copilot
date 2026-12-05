<?php

declare(strict_types=1);

namespace Spp\Package;

final class PackageInspector
{
    public function inspect(string $bytes): array
    {
        $container = (new PackageReader())->read($bytes);
        return [
            'verified' => false,
            'trusted' => false,
            'sections' => $container->getSections(),
        ];
    }
}
