<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Tests\Number\Decimal;

use Guillaumetissier\Maths\Exceptions\InvalidTypeException;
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

final class DecimalImmutableTest extends TestCase
{
    public function testOfCreatesDecimal(): void
    {
        $d = DecimalImmutable::of(12345, 2);

        $this->assertSame(12345, $d->value());
        $this->assertSame(2, $d->scale());
        $this->assertSame('123.45', (string) $d);
    }

    /**
     * @dataProvider dataParseCreatesDecimal
     */
    public function testParseCreatesDecimal(
        string $parsedString,
        int $expectedValue,
        int $expectedScale,
        string $expectedString,
    ): void {
        $d = DecimalImmutable::parse($parsedString);

        $this->assertSame($expectedValue, $d->value());
        $this->assertSame($expectedScale, $d->scale());
        $this->assertSame($expectedString, (string) $d);
    }

    public static function dataParseCreatesDecimal(): \Generator
    {
        yield ['0.075', 75, 3, '0.075'];
        yield ['1.2356', 12356, 4, '1.2356'];
        yield ['-12.50', -125, 1, '-12.5'];
        yield ['-0.00243000', -243, 5, '-0.00243'];
    }

    public function testValReturnsFloatApproximation(): void
    {
        $this->assertEquals(0.001, DecimalImmutable::of(1, 3)->val());
    }

    /**
     * @throws InvalidTypeException
     *
     * @dataProvider dataCompareSameScale
     */
    public function testCompareSameScale(DecimalImmutable $d, ComparableNumber $other, int $expectedResult): void
    {
        $this->assertSame($expectedResult, $d->compare($other));
    }

    public static function dataCompareSameScale(): \Generator
    {
        yield [DecimalImmutable::of(120, 2), DecimalImmutable::of(12, 1), 0];
        yield [DecimalImmutable::of(567, 7), DecimalImmutable::of(567, 8), 1];
        yield [DecimalImmutable::of(2345, 4), DecimalImmutable::of(2345, 1), -1];
        yield [DecimalImmutable::of(98, 1), DecimalImmutable::of(98, 1), 0];
    }

    /**
     * @dataProvider dataAddition
     */
    public function testAddition(DecimalImmutable $d, AdditiveNumber $other, string $expected): void
    {
        $result = $d->add($other);

        $this->assertNotSame($expected, (string) $d);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataAddition(): \Generator
    {
        yield [DecimalImmutable::parse('3.78'), Integer::of(2), '5.78'];
        yield [DecimalImmutable::parse('7.3454'), IntegerImmutable::of(4), '11.3454'];
        yield [DecimalImmutable::parse('1.25'), DecimalImmutable::parse('0.75'), '2'];
        yield [DecimalImmutable::parse('12.1'), DecimalImmutable::parse('5.75'), '17.85'];
        yield [DecimalImmutable::parse('2.51'), Rational::of(1, 4), '2.76'];
        yield [DecimalImmutable::parse('8.45'), RationalImmutable::of(2, 5), '8.85'];
    }

    /**
     * @dataProvider dataSubtraction
     */
    public function testSubtraction(DecimalImmutable $d, AdditiveNumber $other, string $expected): void
    {
        $result = $d->sub($other);

        $this->assertNotSame($expected, (string) $d);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataSubtraction(): \Generator
    {
        yield [DecimalImmutable::parse('3.78'), Integer::of(2), '1.78'];
        yield [DecimalImmutable::parse('7.3454'), IntegerImmutable::of(4), '3.3454'];
        yield [DecimalImmutable::parse('1.25'), DecimalImmutable::parse('4.75'), '-3.5'];
        yield [DecimalImmutable::parse('12.1'), DecimalImmutable::parse('-5.75'), '17.85'];
        yield [DecimalImmutable::parse('2.51'), Rational::of(1, 4), '2.26'];
        yield [DecimalImmutable::parse('8.45'), RationalImmutable::of(2, 5), '8.05'];
    }

    /**
     * @dataProvider dataMultiplication
     */
    public function testMultiplication(DecimalImmutable $d, MultiplicativeNumber $other, string $expected): void
    {
        $result = $d->mul($other);

        $this->assertNotSame($expected, (string) $d);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataMultiplication(): \Generator
    {
        yield [DecimalImmutable::parse('3.78'), Integer::of(2), '7.56'];
        yield [DecimalImmutable::parse('7.3454'), IntegerImmutable::of(4), '29.3816'];
        yield [DecimalImmutable::parse('1.25'), DecimalImmutable::parse('-4.75'), '-5.9375'];
        yield [DecimalImmutable::parse('12.1'), DecimalImmutable::parse('5.75'), '69.575'];
        yield [DecimalImmutable::parse('-2.51'), Rational::of(1, 4), '-0.6275'];
        yield [DecimalImmutable::parse('8.45'), RationalImmutable::of(12, 5), '20.28'];
    }

    /**
     * @dataProvider dataDivision
     */
    public function testDivision(DecimalImmutable $d, DivisibleNumber $other, string $expected): void
    {
        $result = $d->div($other);

        $this->assertNotSame($d, $result);
        $this->assertSame($expected, (string) $result);
    }

    public static function dataDivision(): \Generator
    {
        yield [DecimalImmutable::parse('2.24'), Integer::of(4), '0.56'];
        yield [DecimalImmutable::parse('-3.66'), IntegerImmutable::of(6), '-0.61'];
        yield [DecimalImmutable::parse('1.50'), Decimal::parse('0.5000'), '3'];
        yield [DecimalImmutable::parse('0.153'), DecimalImmutable::of(51, 1), '0.03'];
        yield [DecimalImmutable::parse('1.50'), Rational::of(-2, 3), '-2.25'];
        yield [DecimalImmutable::parse('2.23'), RationalImmutable::of(5, 17), '7.582'];
    }

    /* ---------- Unary operations ---------- */

    /**
     * @dataProvider dataAbsolute
     */
    public function testAbsolute(DecimalImmutable $d, string $expected): void
    {
        $this->assertSame($expected, (string) $d->abs());
    }

    public static function dataAbsolute(): \Generator
    {
        yield [DecimalImmutable::parse('-1.25'), '1.25'];
        yield [DecimalImmutable::of(12345, 2), '123.45'];
    }

    /**
     * @dataProvider dataNegate
     */
    public function testNegate(DecimalImmutable $d, string $expected): void
    {
        $this->assertSame($expected, (string) $d->neg());
    }

    public static function dataNegate(): \Generator
    {
        yield [DecimalImmutable::parse('-1.25'), '1.25'];
        yield [DecimalImmutable::of(12345, 2), '-123.45'];
    }

    /* ---------- Conversions ---------- */

    public function testToIntegerExact(): void
    {
        $this->assertSame(5, DecimalImmutable::parse('5.0')->toInteger()->val());
    }

    public function testToDecimalReturnsSelf(): void
    {
        $d = DecimalImmutable::parse('1.25');

        $this->assertNotSame($d, $d->toDecimal());
        $this->assertSame('1.25', (string) $d->toDecimal());
    }

    public function testToRational(): void
    {
        $r = DecimalImmutable::parse('0.75')->toRational();

        $this->assertSame(3, $r->numerator());
        $this->assertSame(4, $r->denominator());
    }

    //    public function testToReal(): void
    //    {
    //        $r = DecimalImmutable::parse('1.25')->toReal();
    //
    //        $this->assertEquals(1.25, $r->val());
    //    }

    /* ---------- Serialization ---------- */

    public function testJsonSerialize(): void
    {
        $d = DecimalImmutable::parse('2.370');

        $this->assertSame('"2.37"', json_encode($d));
    }

    public function testToStringPreservesScale(): void
    {
        $d = DecimalImmutable::parse('2.600');

        $this->assertSame('2.6', (string) $d);
    }

    /**
     * @dataProvider dataParseTrimsWhitespace
     */
    public function testParseTrimsWhitespace(string $input): void
    {
        $d = DecimalImmutable::parse($input);

        $this->assertSame(15, $d->value());
        $this->assertSame(1, $d->scale());
        $this->assertSame('1.5', (string) $d);
    }

    public static function dataParseTrimsWhitespace(): \Generator
    {
        yield 'trailing space' => ['1.5 '];
        yield 'leading space' => [' 1.5'];
        yield 'trailing newline' => ["1.5\n"];
    }

    public function testOfWithNegativeScale(): void
    {
        $d = DecimalImmutable::of(5, -2);

        $this->assertSame('500', (string) $d);
        $this->assertSame(500, $d->value());
        $this->assertSame(0, $d->scale());
    }

    /**
     * @dataProvider dataParseThrowsOnInvalidString
     */
    public function testParseThrowsOnInvalidString(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DecimalImmutable::parse($value);
    }

    public static function dataParseThrowsOnInvalidString(): \Generator
    {
        yield 'letters' => ['abc'];
        yield 'empty string' => [''];
        yield 'lone point' => ['.'];
        yield 'lone sign' => ['-'];
        yield 'two points' => ['1.2.3'];
        yield 'exponent' => ['1e3'];
        yield 'exponent with decimals' => ['1.5e3'];
        yield 'comma separator' => ['1,5'];
        yield 'space after sign' => ['- 5'];
        yield 'out of range' => ['99999999999999999999.5'];
    }

    /**
     * @dataProvider dataParseNormalizesString
     */
    public function testParseNormalizesString(string $value, string $expected): void
    {
        $this->assertSame($expected, (string) DecimalImmutable::parse($value));
    }

    public static function dataParseNormalizesString(): \Generator
    {
        yield 'no integer part' => ['.5', '0.5'];
        yield 'no fraction' => ['5.', '5'];
        yield 'plus sign' => ['+1.5', '1.5'];
        yield 'negative without integer part' => ['-.5', '-0.5'];
        yield 'leading and trailing zeros' => ['007.50', '7.5'];
        yield 'negative zero' => ['-0', '0'];
        yield 'many trailing zeros' => ['1.50000000000000000000000', '1.5'];
        yield 'many decimals' => ['0.0000000000000000000001', '0.0000000000000000000001'];
    }

    public function testParseZeroWithoutIntegerPart(): void
    {
        foreach (['.0', '.00', '+.0', '-.0'] as $string) {
            $this->assertSame('0', (string) DecimalImmutable::parse($string));
        }
    }
}
