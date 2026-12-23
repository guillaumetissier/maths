<?php

namespace Guillaumetissier\Maths\Tests\Polynomial;

use Guillaumetissier\Maths\Polynomial\Polynomial;
use Guillaumetissier\Maths\Polynomial\PolynomialImmutable;
use Guillaumetissier\Maths\Polynomial\PolynomialInterface;
use PHPUnit\Framework\TestCase;

class PolynomialTest extends TestCase
{
    public function testFromIntegers(): void
    {
        $this->assertSame('3x^3 + 2x^2 + x + 4', (string) Polynomial::fromIntegers([4, 1, 2, 3, 0, 0], false));
    }

    public function testFromIntegersInverted(): void
    {
        $this->assertSame('4x^5 + x^4 + 2x^3 + 3x^2', (string) Polynomial::fromIntegers([4, 1, 2, 3, 0, 0]));
    }

    /**
     * @dataProvider dataAdd
     */
    public function testAdd(Polynomial $p1, PolynomialInterface $p2, string $expected): void
    {
        $result = $p1->add($p2);

        $this->assertSame($expected, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataAdd(): \Generator
    {
        yield [
            Polynomial::parse('x^2 + x + 1'),
            Polynomial::parse('x^2 + x + 1'),
            '2x^2 + 2x + 2',
        ];

        yield [
            Polynomial::parse('x^2 + x + 1'),
            PolynomialImmutable::parse('-1x^2 + 1'),
            'x + 2',
        ];

        yield [
            Polynomial::parse('2.3x^2 + x + 1'),
            Polynomial::parse('-1x^2 + 1'),
            '13/10x^2 + x + 2',
        ];

        yield [
            Polynomial::parse('1/2x^2 + 0.5x + 1'),
            PolynomialImmutable::parse('-1/3x^2 + 1/7'),
            '1/6x^2 + 1/2x + 8/7',
        ];
    }

    /**
     * @dataProvider dataSub
     */
    public function testSub(Polynomial $p1, PolynomialInterface $p2, string $expected): void
    {
        $result = $p1->sub($p2);

        $this->assertSame($expected, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataSub(): \Generator
    {
        yield [
            Polynomial::parse('2.x^2 + 2*x + 2'),
            Polynomial::parse('x^2 + x + 1'),
            'x^2 + x + 1',
        ];

        yield [
            Polynomial::parse('x^2 + x + 1'),
            PolynomialImmutable::parse('-1x^2 + 1'),
            '2x^2 + x',
        ];
    }

    /**
     * @dataProvider dataMul
     */
    public function testMul(Polynomial $p1, PolynomialInterface $p2, string $expected): void
    {
        $result = $p1->mul($p2);

        $this->assertSame($expected, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataMul(): \Generator
    {
        yield [
            Polynomial::parse('2.x^2 + 2*x + 2'),
            Polynomial::parse('x^2 + x + 1'),
            '2x^4 + 4x^3 + 6x^2 + 4x + 2',
        ];

        yield [
            Polynomial::parse('x^2 + x + 1'),
            Polynomial::parse('-1x^2 + 1'),
            '-x^4 + -x^3 + x + 1',
        ];

        yield [
            Polynomial::parse('x + 1'),
            PolynomialImmutable::fromIntegers([1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]),
            'x^11 + x^10',
        ];
    }

    /**
     * @dataProvider dataDiv
     */
    public function testDiv(Polynomial $p1, PolynomialInterface $p2, string $expected): void
    {
        $result = $p1->div($p2);

        $this->assertSame($expected, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataDiv(): \Generator
    {
        yield [
            Polynomial::parse('2.x^3 + 2*x^2 + 2'),
            Polynomial::parse('x^2 + x + 1'),
            '2x',
        ];

        yield [
            Polynomial::parse('x^2 + x + 1'),
            Polynomial::parse('-1x^2 + 1'),
            '-1',
        ];

        yield [
            Polynomial::parse('4x^4 - 3x^3 + 2*x^2 + x - 5'),
            Polynomial::parse('x^2 - 3'),
            '4x^2 + -3x + 14',
        ];

        yield 'divisor degree lowered by cancellation' => [
            Polynomial::parse('x^2'),
            Polynomial::parse('x^2 + x')->sub(Polynomial::parse('x^2')),
            'x',
        ];

        yield 'zero dividend' => [
            Polynomial::parse('0'),
            Polynomial::parse('2'),
            '0',
        ];

        yield 'sparse dividend' => [
            Polynomial::fromIntegers([2 => 1], false),
            Polynomial::parse('x + 1'),
            'x + -1',
        ];
    }

    /**
     * @dataProvider dataDegreeAfterCancellation
     */
    public function testDegreeAfterCancellation(Polynomial $p, int $expectedDegree, string $expected): void
    {
        $this->assertSame($expectedDegree, $p->deg());
        $this->assertSame($expected, (string) $p->dominantCoef());
        $this->assertSame($expected, (string) $p);
    }

    public static function dataDegreeAfterCancellation(): \Generator
    {
        yield 'sub down to a constant' => [Polynomial::parse('x^2 + 1')->sub(Polynomial::parse('x^2')), 0, '1'];
        yield 'fromIntegers leading zeros' => [Polynomial::fromIntegers([0, 0, 1]), 0, '1'];
    }

    /**
     * @dataProvider dataCancelLeadingTerm
     */
    public function testCancelLeadingTerm(Polynomial $p): void
    {
        $this->assertSame(1, $p->deg());
        $this->assertSame('1', (string) $p->dominantCoef());
        $this->assertSame('x', (string) $p);
    }

    public static function dataCancelLeadingTerm(): \Generator
    {
        yield 'sub' => [Polynomial::parse('x^2 + x')->sub(Polynomial::parse('x^2'))];
        yield 'add' => [Polynomial::parse('x^2 + x')->add(Polynomial::parse('-1x^2'))];
    }

    /**
     * @dataProvider dataMod
     */
    public function testMod(Polynomial $p1, PolynomialInterface $p2, string $expected): void
    {
        $result = $p1->mod($p2);

        $this->assertSame($expected, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataMod(): \Generator
    {
        yield 'with remainder' => [
            Polynomial::parse('4x^4 - 3x^3 + 2x^2 + x - 5'),
            Polynomial::parse('x^2 - 3'),
            '-8x + 37',
        ];

        yield 'exact division' => [
            Polynomial::parse('x^2 - 1'),
            PolynomialImmutable::parse('x - 1'),
            '0',
        ];

        yield 'dividend of lower degree' => [
            Polynomial::parse('x + 1'),
            Polynomial::parse('x^2'),
            'x + 1',
        ];

        yield 'zero dividend' => [
            Polynomial::parse('0'),
            Polynomial::parse('2'),
            '0',
        ];

        yield 'sparse dividend' => [
            Polynomial::fromIntegers([2 => 1], false),
            Polynomial::parse('x + 1'),
            '1',
        ];
    }

    /**
     * @dataProvider dataDivisionByZero
     */
    public function testDivisionByZero(string $operation): void
    {
        $this->expectException(\DivisionByZeroError::class);

        Polynomial::parse('x')->{$operation}(Polynomial::parse('0'));
    }

    public static function dataDivisionByZero(): \Generator
    {
        yield 'div' => ['div'];
        yield 'mod' => ['mod'];
    }

    public function testFromIntegersRejectsStringKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Polynomial::fromIntegers(['c' => 0], false);
    }

    public function testModByConstantHasDegreeZero(): void
    {
        $this->assertSame(0, Polynomial::parse('x^2 + 1')->mod(Polynomial::parse('2'))->deg());
        $this->assertSame(0, Polynomial::parse('x^3')->mod(Polynomial::parse('x^2'))->deg());
    }
}
