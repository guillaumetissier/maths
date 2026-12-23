<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Tests\Number\Rational;

use Guillaumetissier\Maths\Exceptions\ConversionException;
use Guillaumetissier\Maths\Number\AdditiveNumber;
use Guillaumetissier\Maths\Number\ComparableNumber;
use Guillaumetissier\Maths\Number\Decimal\Decimal;
use Guillaumetissier\Maths\Number\Decimal\DecimalImmutable;
use Guillaumetissier\Maths\Number\DivisibleNumber;
use Guillaumetissier\Maths\Number\Integer\Integer;
use Guillaumetissier\Maths\Number\Integer\IntegerImmutable;
use Guillaumetissier\Maths\Number\MultiplicativeNumber;
use Guillaumetissier\Maths\Number\Rational\Rational;
use Guillaumetissier\Maths\Number\Rational\RationalImmutable;
use PHPUnit\Framework\TestCase;

final class RationalTest extends TestCase
{
    /**
     * @dataProvider dataCreation
     */
    public function testCreation(Rational $r, int $expectedNumerator, int $expectedDenominator): void
    {
        $this->assertSame($expectedNumerator, $r->numerator());
        $this->assertSame($expectedDenominator, $r->denominator());
    }

    public static function dataCreation(): \Generator
    {
        yield [Rational::of(5), 5, 1];
        yield [Rational::of(4, 2), 2, 1];
        yield [Rational::of(7, 3), 7, 3];
        yield [Rational::of(-15, 7), -15, 7];
        yield [Rational::of(-19, -7), 19, 7];
        yield [Rational::of(19, -13), -19, 13];
        yield [Rational::fromFloat(0.75), 3, 4];
        yield [Rational::fromFloat(-0.7500001, 6), -3, 4];
        yield [Rational::fromFloat(0.750001, 6), 750001, 1000000];
        yield [Rational::parse('1/2'), 1, 2];
        yield [Rational::parse('6 / 8'), 3, 4];
        yield [Rational::parse('7/-5'), -7, 5];
        yield [Rational::parse('-34/ 51'), -2, 3];
        yield [Rational::parse('-5.3'), -53, 10];
        yield [Rational::parse('34.51'), 3451, 100];
        yield [Rational::parse('34.50000'), 69, 2];
    }

    public function testParseInvalidFormat(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Rational::parse('abc');
    }

    public function testToIntExact(): void
    {
        $this->assertSame(2, Rational::parse('6/3')->toInt());
    }

    public function testToIntThrowsWhenNotExact(): void
    {
        $this->expectException(\LogicException::class);

        Rational::parse('3/2')->toInt();
    }

    /**
     * @dataProvider dataCompare
     */
    public function testCompare(Rational $r, ComparableNumber $comparedTo, int $expectedResult): void
    {
        $this->assertSame($expectedResult, $r->compare($comparedTo));
    }

    public static function dataCompare(): \Generator
    {
        yield [Rational::parse('1/2'), Integer::of(2), -1];
        yield [Rational::parse('7/2'), IntegerImmutable::of(3), 1];
        yield [Rational::parse('6/2'), IntegerImmutable::of(3), 0];
        yield [Rational::parse('2/3'), Decimal::of(67, 2), -1];
        yield [Rational::parse('15/7'), DecimalImmutable::of(2), 1];
        yield [Rational::parse('-13/4'), Decimal::parse('-3.25'), 0];
        yield [Rational::parse('2/5'), Rational::of(4, 7), -1];
        yield [Rational::parse('12/5'), Rational::of(13, 7), 1];
        yield [Rational::parse('19/7'), Rational::of(38, 14), 0];
        yield [Rational::parse('3.4'), RationalImmutable::of(17, 5), 0];
        yield [Rational::parse('3.4'), RationalImmutable::of(18, 5), -1];
    }

    public function testJsonSerialize(): void
    {
        $r = Rational::parse('3/4');

        $this->assertSame('"3\/4"', json_encode($r));
    }

    public function testToString(): void
    {
        $r = Rational::parse('10/20');

        $this->assertSame('1/2', (string) $r);
    }

    /**
     * @dataProvider dataAdd
     */
    public function testAdd(Rational $r, AdditiveNumber $other, int $expectedNumerator, int $expectedDenominator): void
    {
        $result = $r->add($other);

        $this->assertSame($r, $result);
        $this->assertSame($expectedNumerator, $result->numerator());
        $this->assertSame($expectedDenominator, $result->denominator());
    }

    public static function dataAdd(): \Generator
    {
        yield [Rational::of(2, 3), Integer::of(3), 11, 3];
        yield [Rational::of(-4, 3), IntegerImmutable::of(4), 8, 3];
        yield [Rational::of(12, 5), Decimal::of(13, 1), 37, 10];
        yield [Rational::of(2, 4), DecimalImmutable::of(-5, 1), 0, 1];
        yield [Rational::of(2, 3), Rational::parse('3/4'), 17, 12];
        yield [Rational::of(1, 6), RationalImmutable::parse('-1 / 34'), 7, 51];
    }

    /**
     * @dataProvider dataSub
     */
    public function testSub(Rational $r, AdditiveNumber $other, int $expectedNumerator, int $expectedDenominator): void
    {
        $result = $r->sub($other);

        $this->assertSame($r, $result);
        $this->assertSame($expectedNumerator, $result->numerator());
        $this->assertSame($expectedDenominator, $result->denominator());
    }

    public static function dataSub(): \Generator
    {
        yield [Rational::of(2, 3), Integer::of(3), -7, 3];
        yield [Rational::of(-4, 3), IntegerImmutable::of(4), -16, 3];
        yield [Rational::of(12, 5), Decimal::of(13, 1), 11, 10];
        yield [Rational::of(2, 4), DecimalImmutable::of(-5, 1), 1, 1];
        yield [Rational::of(2, 3), Rational::parse('3/4'), -1, 12];
        yield [Rational::of(1, 6), RationalImmutable::parse('-1 / 34'), 10, 51];
    }

    /**
     * @dataProvider dataMul
     */
    public function testMul(
        Rational $r,
        MultiplicativeNumber $other,
        int $expectedNumerator,
        int $expectedDenominator,
    ): void {
        $result = $r->mul($other);

        $this->assertSame($r, $result);
        $this->assertSame($expectedNumerator, $result->numerator());
        $this->assertSame($expectedDenominator, $result->denominator());
    }

    public static function dataMul(): \Generator
    {
        yield [Rational::of(2, 3), Integer::of(3), 2, 1];
        yield [Rational::of(-4, 3), IntegerImmutable::of(4), -16, 3];
        yield [Rational::of(12, 5), Decimal::of(13, 1), 78, 25];
        yield [Rational::of(2, 4), DecimalImmutable::of(-5, 1), -1, 4];
        yield [Rational::of(2, 3), Rational::parse('3/4'), 1, 2];
        yield [Rational::of(1, 6), RationalImmutable::parse('-1 / 34'), -1, 204];
    }

    /**
     * @dataProvider dataDiv
     */
    public function testDiv(
        Rational $r,
        DivisibleNumber $other,
        int $expectedNumerator,
        int $expectedDenominator,
    ): void {
        $result = $r->div($other);

        $this->assertSame($r, $result);
        $this->assertSame($expectedNumerator, $result->numerator());
        $this->assertSame($expectedDenominator, $result->denominator());
    }

    public static function dataDiv(): \Generator
    {
        yield [Rational::of(2, 3), Integer::of(3), 2, 9];
        yield [Rational::of(-4, 3), IntegerImmutable::of(4), -1, 3];
        yield [Rational::of(12, 5), Decimal::of(13, 1), 24, 13];
        yield [Rational::of(2, 4), DecimalImmutable::of(-5, 1), -1, 1];
        yield [Rational::of(2, 3), Rational::parse('3/4'), 8, 9];
        yield [Rational::of(1, 6), RationalImmutable::parse('-1 / 34'), -17, 3];
    }

    /**
     * @dataProvider dataAbsolute
     */
    public function testAbsolute(Rational $r, int $expectedNumerator, int $expectedDenominator): void
    {
        $result = $r->abs();

        $this->assertSame($r, $result);
        $this->assertSame($expectedNumerator, $result->numerator());
        $this->assertSame($expectedDenominator, $result->denominator());
    }

    public static function dataAbsolute(): \Generator
    {
        yield [Rational::parse('14 /-21'), 2, 3];
        yield [Rational::parse('-3/-6'), 1, 2];
        yield [Rational::parse('-3 / 4'), 3, 4];
    }

    /**
     * @dataProvider dataNegate
     */
    public function testNegate(Rational $r, int $expectedNumerator, int $expectedDenominator): void
    {
        $result = $r->neg();

        $this->assertSame($r, $result);
        $this->assertSame($expectedNumerator, $result->numerator());
        $this->assertSame($expectedDenominator, $result->denominator());
    }

    public static function dataNegate(): \Generator
    {
        yield [Rational::parse('14/-21'), 2, 3];
        yield [Rational::parse('-3 / -6'), -1, 2];
        yield [Rational::parse('-3/4'), 3, 4];
    }

    /**
     * @dataProvider dataToDecimalThrows
     */
    public function testToDecimalThrows(Rational $r): void
    {
        $this->expectException(ConversionException::class);

        $r->toDecimal();
    }

    public static function dataToDecimalThrows(): \Generator
    {
        yield 'integer overflow' => [Rational::of(PHP_INT_MAX, 2)];
        yield 'non terminating decimal' => [Rational::of(1, 3)];
    }

    public function testToDecimalWithLargeScaleIsExact(): void
    {
        $this->assertSame('0.00000095367431640625', (string) Rational::of(1, 2 ** 20)->toDecimal());
    }

    public function testToIntegerThrowsWhenNotExact(): void
    {
        $this->expectException(ConversionException::class);

        Rational::of(1, 2)->toInteger();
    }

    /**
     * @dataProvider dataFromFloatTooLarge
     */
    public function testFromFloatTooLarge(float $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Rational::fromFloat($value);
    }

    public static function dataFromFloatTooLarge(): \Generator
    {
        yield 'positive' => [1e10];
        yield 'negative' => [-1e10];
    }

    public function testFromFloatLargeValueWithLowerPrecision(): void
    {
        $r = Rational::fromFloat(1e10, 2);

        $this->assertSame(10000000000, $r->numerator());
        $this->assertSame(1, $r->denominator());
    }

    public function testFromFloatRejectsLowestInteger(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Rational::fromFloat((float) PHP_INT_MIN, 0);
    }

    /**
     * @dataProvider dataParseThrowsOnInvalidString
     */
    public function testParseThrowsOnInvalidString(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Rational::parse($value);
    }

    public static function dataParseThrowsOnInvalidString(): \Generator
    {
        yield 'negative fraction part' => ['1.-5'];
        yield 'spaces around point' => ['1 . 5'];
        yield 'integer out of range' => ['99999999999999999999'];
        yield 'denominator out of range' => ['1/99999999999999999999'];
        yield 'decimal out of range' => ['99999999999999999999.5'];
        yield 'too many decimals' => ['0.0000000000000000000001'];
        yield 'zero denominator' => ['1/0'];
    }

    /**
     * @dataProvider dataParseNormalizesString
     */
    public function testParseNormalizesString(string $value, int $numerator, int $denominator): void
    {
        $r = Rational::parse($value);

        $this->assertSame($numerator, $r->numerator());
        $this->assertSame($denominator, $r->denominator());
    }

    public static function dataParseNormalizesString(): \Generator
    {
        yield 'negative decimal' => ['-0.25', -1, 4];
        yield 'spaced fraction, negative denominator' => ['6 / -8', -3, 4];
        yield 'many trailing zeros' => ['1.50000000000000000000000', 3, 2];
        yield '18 decimals' => ['0.000000000000000001', 1, 1000000000000000000];
    }

    /**
     * @dataProvider dataParseLowestInteger
     */
    public function testParseRejectsLowestInteger(string $string): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Rational::parse($string);
    }

    public static function dataParseLowestInteger(): \Generator
    {
        yield 'integer' => ['-9223372036854775808'];
        yield 'decimal' => ['-922337203685477580.8'];
        yield 'denominator' => ['1/-9223372036854775808'];
    }
}
