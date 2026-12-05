<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Spp\Crypto\Ed25519Field;

$cases = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$results = [];
foreach ($cases as $case) {
    $left = hex2bin($case['left']);
    $right = hex2bin($case['right']);
    if ($left === false || $right === false || strlen($left) !== 32 || strlen($right) !== 32) {
        throw new InvalidArgumentException('Field operands must be 32-byte hexadecimal values');
    }

    $result = [
        'add' => bin2hex(Ed25519Field::add($left, $right)),
        'subtract' => bin2hex(Ed25519Field::subtract($left, $right)),
        'multiply' => bin2hex(Ed25519Field::multiply($left, $right)),
        'square' => bin2hex(Ed25519Field::square($left)),
    ];
    if ($case['invert']) {
        $result['invert'] = bin2hex(Ed25519Field::invert($left));
    }
    if ($case['exponent'] !== null) {
        $result['pow'] = bin2hex(Ed25519Field::pow($left, $case['exponent']));
    }
    $results[] = $result;
}

echo json_encode($results, JSON_THROW_ON_ERROR), PHP_EOL;
