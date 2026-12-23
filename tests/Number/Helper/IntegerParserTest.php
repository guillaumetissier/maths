<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Tests\Number\Helper;

use Guillaumetissier\Maths\Number\Helper\IntegerParser;
use PHPUnit\Framework\TestCase;

final class IntegerParserTest extends TestCase
{
    /**
     * @dataProvider dataParse
     */
    public function testParse(string $value, int $expected): void
    {
        $this->assertSame($expected, IntegerParser::parse($value));
    }

    public static function dataParse(): \Generator
    {
        yield 'zero' => ['0', 0];
        yield 'negative zero' => ['-0', 0];
        yield 'only zeros' => ['000', 0];
        yield 'plus sign' => ['+5', 5];
        yield 'negative' => ['-5', -5];
        yield 'leading zeros' => ['007', 7];
        yield 'negative with leading zeros' => ['-007', -7];
        yield 'PHP_INT_MAX' => [(string) PHP_INT_MAX, PHP_INT_MAX];
        yield 'PHP_INT_MIN' => [(string) PHP_INT_MIN, PHP_INT_MIN];
        yield 'PHP_INT_MAX with leading zeros' => ['000'.PHP_INT_MAX, PHP_INT_MAX];
    }

    /**
     * @dataProvider dataParseThrowsOnInvalidString
     */
    public function testParseThrowsOnInvalidString(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        IntegerParser::parse($value);
    }

    public static function dataParseThrowsOnInvalidString(): \Generator
    {
        yield 'empty string' => [''];
        yield 'trailing newline' => ["5\n"];
        yield 'leading space' => [' 5'];
        yield 'lone sign' => ['-'];
        yield 'decimal' => ['1.5'];
        yield 'above PHP_INT_MAX' => ['9223372036854775808'];
        yield 'below PHP_INT_MIN' => ['-9223372036854775809'];
    }
}
