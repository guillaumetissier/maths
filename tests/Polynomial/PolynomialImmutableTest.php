<?php

namespace Guillaumetissier\Maths\Tests\Polynomial;

use Guillaumetissier\Maths\Polynomial\Polynomial;
use Guillaumetissier\Maths\Polynomial\PolynomialImmutable;
use Guillaumetissier\Maths\Polynomial\PolynomialInterface;
use PHPUnit\Framework\TestCase;

class PolynomialImmutableTest extends TestCase
{
    /**
     * @param array<int> $integers
     *
     * @dataProvider dataFromIntegers
     */
    public function testFromIntegers(array $integers, bool $inverted, int $expectedDegree, string $expected): void
    {
        $p = PolynomialImmutable::fromIntegers($integers, $inverted);

        $this->assertSame($expectedDegree, $p->deg());
        $this->assertSame($expected, (string) $p);
    }

    public static function dataFromIntegers(): \Generator
    {
        yield 'trailing zeros' => [[4, 1, 2, 3, 0, 0], false, 3, '3x^3 + 2x^2 + x + 4'];
        yield 'inverted' => [[4, 1, 2, 3, 0, 0], true, 5, '4x^5 + x^4 + 2x^3 + 3x^2'];
        yield 'inverted leading zeros' => [[0, 0, 1], true, 0, '1'];
        yield 'sparse' => [[2 => 1], false, 2, 'x^2'];
        yield 'all zeros' => [[0, 0], true, 0, '0'];
        yield 'empty' => [[], true, 0, '0'];
    }

    /**
     * @dataProvider dataAdd
     */
    public function testAdd(PolynomialImmutable $p1, PolynomialInterface $p2, string $expected): void
    {
        $original = (string) $p1;

        $result = $p1->add($p2);

        $this->assertNotSame($p1, $result);
        $this->assertSame($original, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataAdd(): \Generator
    {
        yield 'same degree' => [PolynomialImmutable::parse('x^2 + x + 1'), PolynomialImmutable::parse('x^2 + x + 1'), '2x^2 + 2x + 2'];
        yield 'rational coefficients' => [PolynomialImmutable::parse('1/2x^2 + 0.5x + 1'), Polynomial::parse('-1/3x^2 + 1/7'), '1/6x^2 + 1/2x + 8/7'];
        yield 'leading term cancels' => [PolynomialImmutable::parse('x^2 + x'), PolynomialImmutable::parse('-1x^2'), 'x'];
    }

    /**
     * @dataProvider dataSub
     */
    public function testSub(PolynomialImmutable $p1, PolynomialInterface $p2, string $expected): void
    {
        $original = (string) $p1;

        $result = $p1->sub($p2);

        $this->assertNotSame($p1, $result);
        $this->assertSame($original, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataSub(): \Generator
    {
        yield 'lower degree result' => [PolynomialImmutable::parse('2x^2 + 2x + 2'), PolynomialImmutable::parse('x^2 + x + 1'), 'x^2 + x + 1'];
        yield 'leading term cancels' => [PolynomialImmutable::parse('x^2 + x'), Polynomial::parse('x^2'), 'x'];
        yield 'everything cancels' => [PolynomialImmutable::parse('x'), PolynomialImmutable::parse('x'), '0'];
    }

    /**
     * @dataProvider dataMul
     */
    public function testMul(PolynomialImmutable $p1, PolynomialInterface $p2, string $expected): void
    {
        $original = (string) $p1;

        $result = $p1->mul($p2);

        $this->assertNotSame($p1, $result);
        $this->assertSame($original, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataMul(): \Generator
    {
        yield 'quadratics' => [PolynomialImmutable::parse('x^2 + x + 1'), Polynomial::parse('-1x^2 + 1'), '-x^4 + -x^3 + x + 1'];
        yield 'by zero' => [PolynomialImmutable::parse('x^2 + 1'), PolynomialImmutable::parse('0'), '0'];
    }

    /**
     * @dataProvider dataDiv
     */
    public function testDiv(PolynomialImmutable $p1, PolynomialInterface $p2, string $expected): void
    {
        $original = (string) $p1;

        $result = $p1->div($p2);

        $this->assertNotSame($p1, $result);
        $this->assertSame($original, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataDiv(): \Generator
    {
        yield 'with remainder' => [PolynomialImmutable::parse('4x^4 - 3x^3 + 2x^2 + x - 5'), Polynomial::parse('x^2 - 3'), '4x^2 + -3x + 14'];
        yield 'divisor degree lowered by cancellation' => [PolynomialImmutable::parse('x^2'), PolynomialImmutable::parse('x^2 + x')->sub(PolynomialImmutable::parse('x^2')), 'x'];
        yield 'zero dividend' => [PolynomialImmutable::parse('0'), PolynomialImmutable::parse('2'), '0'];
        yield 'sparse dividend' => [PolynomialImmutable::fromIntegers([2 => 1], false), PolynomialImmutable::parse('x + 1'), 'x + -1'];
    }

    /**
     * @dataProvider dataMod
     */
    public function testMod(PolynomialImmutable $p1, PolynomialInterface $p2, string $expected): void
    {
        $original = (string) $p1;

        $result = $p1->mod($p2);

        $this->assertNotSame($p1, $result);
        $this->assertSame($original, (string) $p1);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataMod(): \Generator
    {
        yield 'with remainder' => [PolynomialImmutable::parse('4x^4 - 3x^3 + 2x^2 + x - 5'), Polynomial::parse('x^2 - 3'), '-8x + 37'];
        yield 'exact division' => [PolynomialImmutable::parse('x^2 - 1'), PolynomialImmutable::parse('x - 1'), '0'];
        yield 'dividend of lower degree' => [PolynomialImmutable::parse('x + 1'), PolynomialImmutable::parse('x^2'), 'x + 1'];
        yield 'zero dividend' => [PolynomialImmutable::parse('0'), PolynomialImmutable::parse('2'), '0'];
        yield 'sparse dividend' => [PolynomialImmutable::fromIntegers([2 => 1], false), PolynomialImmutable::parse('x + 1'), '1'];
    }

    /**
     * @dataProvider dataDivisionByZero
     */
    public function testDivisionByZero(string $operation): void
    {
        $this->expectException(\DivisionByZeroError::class);

        PolynomialImmutable::parse('x')->{$operation}(PolynomialImmutable::parse('0'));
    }

    public static function dataDivisionByZero(): \Generator
    {
        yield 'div' => ['div'];
        yield 'mod' => ['mod'];
    }

    public function testFromIntegersRejectsStringKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PolynomialImmutable::fromIntegers(['c' => 0], false);
    }

    public function testModByConstantHasDegreeZero(): void
    {
        $this->assertSame(0, PolynomialImmutable::parse('x^2 + 1')->mod(PolynomialImmutable::parse('2'))->deg());
        $this->assertSame(0, PolynomialImmutable::parse('x^3')->mod(PolynomialImmutable::parse('x^2'))->deg());
    }
}
