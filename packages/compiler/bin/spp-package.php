<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/vendor/autoload.php';

use Spp\Package\InvalidSpbException;
use Spp\Package\PackageInspector;

if ($argc !== 3 || $argv[1] !== 'inspect') {
    fwrite(STDERR, "Usage: php packages/compiler/bin/spp-package.php inspect <file>\n");
    exit(64);
}

$path = $argv[2];
$bytes = @file_get_contents($path);
if ($bytes === false) {
    fwrite(STDERR, "Unable to read package file: " . $path . "\n");
    exit(65);
}

try {
    $inspection = (new PackageInspector())->inspect($bytes);
    echo json_encode($inspection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} catch (InvalidSpbException $exception) {
    fwrite(STDERR, $exception->getDiagnosticCode() . ': ' . $exception->getMessage() . "\n");
    exit(66);
}
