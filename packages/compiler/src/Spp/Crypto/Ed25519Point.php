<?php

declare(strict_types=1);

namespace Spp\Crypto;

final class Ed25519Point
{
    private string $x;
    private string $y;
    private string $z;
    private string $t;

    public function __construct(string $x, string $y, string $z, string $t)
    {
        $this->x = $x;
        $this->y = $y;
        $this->z = $z;
        $this->t = $t;
    }

    public static function identity(): self
    {
        return new self(
            Ed25519Field::zero(),
            Ed25519Field::one(),
            Ed25519Field::one(),
            Ed25519Field::zero(),
        );
    }

    public static function fromAffine(string $x, string $y): self
    {
        return new self(
            $x,
            $y,
            Ed25519Field::one(),
            Ed25519Field::multiply($x, $y),
        );
    }

    public function x(): string
    {
        return $this->x;
    }

    public function y(): string
    {
        return $this->y;
    }

    public function z(): string
    {
        return $this->z;
    }

    public function t(): string
    {
        return $this->t;
    }

    public function equals(self $other): bool
    {
        if (Ed25519Field::equals($this->z, Ed25519Field::zero())
            || Ed25519Field::equals($other->z, Ed25519Field::zero())) {
            return false;
        }
        $xLeft = Ed25519Field::multiply($this->x, $other->z);
        $xRight = Ed25519Field::multiply($other->x, $this->z);
        $yLeft = Ed25519Field::multiply($this->y, $other->z);
        $yRight = Ed25519Field::multiply($other->y, $this->z);
        return Ed25519Field::equals($xLeft, $xRight)
            && Ed25519Field::equals($yLeft, $yRight);
    }

    public function isIdentity(): bool
    {
        return Ed25519Field::equals($this->x, Ed25519Field::zero())
            && Ed25519Field::equals($this->y, $this->z);
    }

    public function add(self $other): self
    {
        $field = Ed25519Field::class;
        $a = Ed25519Field::multiply(
            Ed25519Field::subtract($this->y, $this->x),
            Ed25519Field::subtract($other->y, $other->x),
        );
        $b = Ed25519Field::multiply(
            Ed25519Field::add($this->y, $this->x),
            Ed25519Field::add($other->y, $other->x),
        );
        $c = Ed25519Field::multiply(
            Ed25519Field::multiply(Ed25519Field::two(), Ed25519Field::d()),
            Ed25519Field::multiply($this->t, $other->t),
        );
        $d = Ed25519Field::multiply(
            Ed25519Field::two(),
            Ed25519Field::multiply($this->z, $other->z),
        );
        $e = Ed25519Field::subtract($b, $a);
        $f = Ed25519Field::subtract($d, $c);
        $g = Ed25519Field::add($d, $c);
        $h = Ed25519Field::add($b, $a);

        return new self(
            Ed25519Field::multiply($e, $f),
            Ed25519Field::multiply($g, $h),
            Ed25519Field::multiply($f, $g),
            Ed25519Field::multiply($e, $h),
        );
    }

    public function double(): self
    {
        return $this->add($this);
    }

    public function scalarMultiply(string $scalarBytes): self
    {
        if (strlen($scalarBytes) !== 32) {
            throw new \InvalidArgumentException('Scalar must be exactly 32 bytes');
        }
        $result = self::identity();
        $operand = $this;
        for ($bit = 252; $bit >= 0; $bit--) {
            $result = $result->double();
            if (Ed25519Field::parseScalarByteBit($scalarBytes, $bit) === 1) {
                $result = $result->add($operand);
            }
        }
        return $result;
    }
}
