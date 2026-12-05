<?php

declare(strict_types=1);

namespace Spp\Tests\CustomEd25519;

use PHPUnit\Framework\TestCase;
use Spp\Crypto\Ed25519Field;
use Spp\Crypto\Ed25519Point;

final class Ed25519PointArithmeticTest extends TestCase
{
    public function testBasePointScalarMultiplesMatchIndependentAffineOracle(): void
    {
        $base = Ed25519Point::fromAffine(
            hex2bin('1ad5258f602d56c9b2a7259560c72c695cdcd6fd31e2a4c0fe536ecdd3366921'),
            hex2bin('5866666666666666666666666666666666666666666666666666666666666666'),
        );
        $cases = [
            [
                str_repeat('0', 64),
                '0000000000000000000000000000000000000000000000000000000000000000',
                '0100000000000000000000000000000000000000000000000000000000000000',
            ],
            [
                '0100000000000000000000000000000000000000000000000000000000000000',
                '1ad5258f602d56c9b2a7259560c72c695cdcd6fd31e2a4c0fe536ecdd3366921',
                '5866666666666666666666666666666666666666666666666666666666666666',
            ],
            [
                '0200000000000000000000000000000000000000000000000000000000000000',
                '0ece43284ea1c5835fa4d715458e0d08ace733187d3b043d6c045a9f4c38ab36',
                'c9a3f86aae465f0e56513864510f3997561fa2c9e85ea21dc2292309f3cd6022',
            ],
            [
                '0300000000000000000000000000000000000000000000000000000000000000',
                '5ce2f8d35f4862ac86486281199843633ac8da3e74aef41f498f92224a9cae67',
                'd4b4f5784868c3020403246717ec169ff79e26608ea126a1ab69ee77d1b16712',
            ],
            [
                '0800000000000000000000000000000000000000000000000000000000000000',
                'c884a508bcfd873b998b69807bc63aeb93cf4ef85c2d8642b671d7975fe14267',
                'b4b937fca95b2f1e93e41e62fc3c78818ff38a66096fad6e7973e5c90006d321',
            ],
            [
                'ecd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010',
                'd32ada709fd2a9364d58da6a9f38d396a3232902ce1d5b3f01ac91322cc9965e',
                '5866666666666666666666666666666666666666666666666666666666666666',
            ],
            [
                'edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010',
                '0000000000000000000000000000000000000000000000000000000000000000',
                '0100000000000000000000000000000000000000000000000000000000000000',
            ],
            [
                'eed3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010',
                '1ad5258f602d56c9b2a7259560c72c695cdcd6fd31e2a4c0fe536ecdd3366921',
                '5866666666666666666666666666666666666666666666666666666666666666',
            ],
        ];

        foreach ($cases as [$scalarHex, $expectedX, $expectedY]) {
            $multiple = $base->scalarMultiply(hex2bin($scalarHex));
            [$x, $y] = $this->toAffine($multiple);

            self::assertSame($expectedX, bin2hex($x), 'scalar=' . $scalarHex);
            self::assertSame($expectedY, bin2hex($y), 'scalar=' . $scalarHex);
        }

        $minusOne = $base->scalarMultiply(hex2bin(
            'ecd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010',
        ));
        self::assertTrue($minusOne->add($base)->isIdentity());

        $fixture = Ed25519Point::fromAffine(
            hex2bin('bf6c64cca097131fff581ff7b2cdcd8b04f4953757dc833dd4c2ddbd36d20127'),
            hex2bin('016eb9b2edff73130a5db548c8e5af7cf44b524ed3978ea2f1810c9846e41f07'),
        );
        self::assertTrue(
            $fixture->scalarMultiply(hex2bin(
                'edd3f55c1a631258d69cf7a2def9de1400000000000000000000000000000010',
            ))->isIdentity(),
        );
    }

    public function testExtendedPointAdditionLawsAgainstIndependentMultiples(): void
    {
        $base = Ed25519Point::fromAffine(
            hex2bin('1ad5258f602d56c9b2a7259560c72c695cdcd6fd31e2a4c0fe536ecdd3366921'),
            hex2bin('5866666666666666666666666666666666666666666666666666666666666666'),
        );
        $twice = $base->scalarMultiply(hex2bin(
            '0200000000000000000000000000000000000000000000000000000000000000',
        ));
        $thrice = $base->scalarMultiply(hex2bin(
            '0300000000000000000000000000000000000000000000000000000000000000',
        ));
        $identity = Ed25519Point::identity();
        $inverse = Ed25519Point::fromAffine(
            Ed25519Field::negate($base->x()),
            $base->y(),
        );

        self::assertTrue($base->add($identity)->equals($base));
        self::assertTrue($identity->add($base)->equals($base));
        self::assertTrue($base->add($inverse)->isIdentity());
        self::assertTrue($base->add($thrice)->equals($thrice->add($base)));
        self::assertTrue($base->add($twice)->equals($thrice));
        self::assertTrue($base->add($base)->equals($twice));
        self::assertTrue($base->double()->equals($twice));
        self::assertTrue(
            $base->add($twice->add($thrice))->equals($base->add($twice)->add($thrice)),
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function toAffine(Ed25519Point $point): array
    {
        $inverseZ = Ed25519Field::invert($point->z());
        return [
            Ed25519Field::multiply($point->x(), $inverseZ),
            Ed25519Field::multiply($point->y(), $inverseZ),
        ];
    }
}
