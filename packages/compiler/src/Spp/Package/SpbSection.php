<?php

declare(strict_types=1);

namespace Spp\Package;

final class SpbSection
{
    private string $type;
    private int $flags;
    private int $offset;
    private int $length;
    private string $payload;

    public function __construct(string $type, int $flags, int $offset, int $length, string $payload)
    {
        $this->type = $type;
        $this->flags = $flags;
        $this->offset = $offset;
        $this->length = $length;
        $this->payload = $payload;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getFlags(): int
    {
        return $this->flags;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getLength(): int
    {
        return $this->length;
    }

    public function getPayload(): string
    {
        return $this->payload;
    }
}
