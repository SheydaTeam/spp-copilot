<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Spp\Crypto\Ed25519Field;
use Spp\Crypto\Ed25519Point;
use Spp\Crypto\Ed25519PublicKeyValidator;

if ($argc !== 3 || strlen($argv[1]) !== 64 || strlen($argv[2]) !== 64) {
    fwrite(STDERR, "Usage: php scalar-trace.php <key-hex> <scalar-hex>\n");
    exit(2);
}

$publicKey = hex2bin($argv[1]);
$scalar = hex2bin($argv[2]);
if ($publicKey === false || $scalar === false) {
    fwrite(STDERR, "Key and scalar must be hexadecimal.\n");
    exit(2);
}

$decode = new ReflectionMethod(Ed25519PublicKeyValidator::class, 'decode');
$decode->setAccessible(true);
$coordinates = $decode->invoke(null, $publicKey);
if ($coordinates === null) {
    fwrite(STDERR, "Key does not decode.\n");
    exit(2);
}

$operand = Ed25519Point::fromAffine($coordinates[0], $coordinates[1]);
$result = Ed25519Point::identity();
$trace = [];
$record = static function (int $bit, string $stage, Ed25519Point $point) use (&$trace): void {
    if (Ed25519Field::equals($point->z(), Ed25519Field::zero())) {
        throw new RuntimeException('Projective Z is zero');
    }
    if (!Ed25519Field::equals(
        Ed25519Field::multiply($point->x(), $point->y()),
        Ed25519Field::multiply($point->z(), $point->t()),
    )) {
        throw new RuntimeException('Extended-coordinate invariant failed');
    }

    $inverseZ = Ed25519Field::invert($point->z());
    $trace[] = [
        'bit' => $bit,
        'stage' => $stage,
        'x' => bin2hex(Ed25519Field::multiply($point->x(), $inverseZ)),
        'y' => bin2hex(Ed25519Field::multiply($point->y(), $inverseZ)),
    ];
};

for ($bit = 252; $bit >= 0; $bit--) {
    $result = $result->double();
    $record($bit, 'double', $result);
    if (Ed25519Field::parseScalarByteBit($scalar, $bit) === 1) {
        $result = $result->add($operand);
        $record($bit, 'add', $result);
    }
}

echo json_encode($trace, JSON_THROW_ON_ERROR), PHP_EOL;
