<?php

declare(strict_types=1);

$deterministic = json_decode(
    file_get_contents(__DIR__ . '/fixtures/deterministic-public-keys.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$vectors = require dirname(__DIR__) . '/native-sodium/fixtures/public-key-vectors.php';

echo json_encode([
    'deterministic' => $deterministic['fixtures'],
    'positive' => $vectors['positive'],
    'mixed_order' => $vectors['mixed_order']['vectors'],
], JSON_THROW_ON_ERROR);
