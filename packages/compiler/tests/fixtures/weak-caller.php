<?php

function weak_to_weak(mixed $value): int
{
    return weak_native_identity($value);
}

function weak_to_strict(mixed $value): int
{
    return strict_native_identity($value);
}

function weak_native_identity(int $value): int
{
    return $value;
}
