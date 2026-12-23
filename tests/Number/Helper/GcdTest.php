<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Tests\Number\Helper;

use Guillaumetissier\Maths\Number\Helper\Gcd;
use PHPUnit\Framework\TestCase;

final class GcdTest extends TestCase
{
    /**
     * @dataProvider dataCalculate
     */
    public function testCalculate(int $a, int $b, int $expected): void
    {
        $this->assertSame($expected, Gcd::calculate($a, $b));
    }

    public static function dataCalculate(): \Generator
    {
        yield 'positive' => [4, 6, 2];
        yield 'negative b' => [4, -6, 2];
        yield 'negative a' => [-4, 6, 2];
        yield 'both negative' => [-4, -6, 2];
        yield 'zero b' => [-4, 0, 4];
        yield 'zero a' => [0, -4, 4];
        yield 'both zero' => [0, 0, 0];
        yield 'coprime' => [-7, 9, 1];
    }
}
