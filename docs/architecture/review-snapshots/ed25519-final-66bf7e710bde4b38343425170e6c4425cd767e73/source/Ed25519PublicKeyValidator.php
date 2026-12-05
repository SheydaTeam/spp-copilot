<?php

declare(strict_types=1);

namespace Spp\Crypto;

final class Ed25519PublicKeyValidator
{
    private const L_HEX = 'edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010';

    public static function validate(string $publicKey): bool
    {
        if (PHP_INT_SIZE !== 8) {
            return false;
        }
        if (strlen($publicKey) !== 32) {
            return false;
        }

        try {
            $decoded = self::decode($publicKey);
            if ($decoded === null) {
                return false;
            }

            [$x, $y] = $decoded;
            if (Ed25519Field::equals($x, Ed25519Field::zero())
                && Ed25519Field::equals($y, Ed25519Field::one())) {
                return false;
            }

            $point = Ed25519Point::fromAffine($x, $y);
            $scalarBytes = hex2bin(self::L_HEX);
            if ($scalarBytes === false) {
                return false;
            }
            $multiple = $point->scalarMultiply($scalarBytes);
            return $multiple->isIdentity();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private static function decode(string $publicKey): ?array
    {
        $sign = (ord($publicKey[31]) >> 7) & 1;
        $yBytes = substr($publicKey, 0, 32);
        $yBytes[31] = chr(ord($yBytes[31]) & 0x7f);
        $y = Ed25519Field::fromBytes($yBytes, 32);

        if (!Ed25519Field::isCanonical($y)
            || self::yIsAtLeastP($yBytes)) {
            return null;
        }

        $ySquared = Ed25519Field::square($y);
        $u = Ed25519Field::subtract($ySquared, Ed25519Field::one());
        $v = Ed25519Field::add(
            Ed25519Field::multiply(Ed25519Field::d(), $ySquared),
            Ed25519Field::one(),
        );
        if (Ed25519Field::equals($v, Ed25519Field::zero())) {
            return null;
        }

        $vCubed = Ed25519Field::multiply(
            $v,
            Ed25519Field::square($v),
        );
        $uVCubed = Ed25519Field::multiply($u, $vCubed);
        $uVSeventh = Ed25519Field::multiply(
            $u,
            Ed25519Field::multiply(
                $v,
                Ed25519Field::multiply(
                    Ed25519Field::square($v),
                    Ed25519Field::square(
                        Ed25519Field::square($v),
                    ),
                ),
            ),
        );
        $rootFactor = Ed25519Field::pow(
            $uVSeventh,
            '0ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffd',
        );
        $x = Ed25519Field::multiply($uVCubed, $rootFactor);

        $vXSquared = Ed25519Field::multiply(
            $v,
            Ed25519Field::square($x),
        );
        if (!Ed25519Field::equals($vXSquared, $u)) {
            $negativeU = Ed25519Field::negate($u);
            if (!Ed25519Field::equals($vXSquared, $negativeU)) {
                return null;
            }
            $x = Ed25519Field::multiply($x, Ed25519Field::sqrtMinusOne());
            $vXSquared = Ed25519Field::multiply(
                $v,
                Ed25519Field::square($x),
            );
            if (!Ed25519Field::equals($vXSquared, $u)) {
                return null;
            }
        }

        $xBytes = Ed25519Field::toBytes($x);
        $xParity = Ed25519Field::equals($x, Ed25519Field::zero())
            ? 0
            : (ord($xBytes[0]) & 1);
        if ($xParity !== $sign) {
            $x = Ed25519Field::negate($x);
        }
        $xBytes = Ed25519Field::toBytes($x);
        if (Ed25519Field::equals($x, Ed25519Field::zero()) && $sign === 1) {
            return null;
        }
        if ((ord($xBytes[0]) & 1) !== $sign) {
            return null;
        }

        $roundTrip = Ed25519Field::toBytes($y);
        $roundTrip[31] = chr(ord($roundTrip[31]) | ($sign << 7));
        if ($roundTrip !== $publicKey) {
            return null;
        }

        $left = Ed25519Field::subtract(
            Ed25519Field::square($y),
            Ed25519Field::square($x),
        );
        $right = Ed25519Field::add(
            Ed25519Field::one(),
            Ed25519Field::multiply(
                Ed25519Field::d(),
                Ed25519Field::multiply(
                    Ed25519Field::square($x),
                    Ed25519Field::square($y),
                ),
            ),
        );
        if (!Ed25519Field::equals($left, $right)) {
            return null;
        }

        return [$x, $y];
    }

    private static function yIsAtLeastP(string $yBytes): bool
    {
        $pBytes = hex2bin('edffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff7f');
        if ($pBytes === false) {
            return true;
        }
        for ($index = 31; $index >= 0; $index--) {
            $byte = ord($yBytes[$index]);
            $pByte = ord($pBytes[$index]);
            if ($byte < $pByte) {
                return false;
            }
            if ($byte > $pByte) {
                return true;
            }
        }
        return true;
    }
}
