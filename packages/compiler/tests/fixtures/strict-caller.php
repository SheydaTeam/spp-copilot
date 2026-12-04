<?php

declare(strict_types=1);

function strict_to_weak(mixed $value): int
{
    return weak_native_identity($value);
}

function strict_to_strict(mixed $value): int
{
    return strict_native_identity($value);
}

function strict_native_identity(int $value): int
{
    return $value;
}
