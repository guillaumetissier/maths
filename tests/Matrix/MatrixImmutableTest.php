<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Tests\Matrix;

use Guillaumetissier\Maths\Matrix\MatrixImmutable;
use PHPUnit\Framework\TestCase;

final class MatrixImmutableTest extends TestCase
{
    public function testConstructAndGetters(): void
    {
        $data = [
            [1.0, 2.0],
            [3.0, 4.0],
        ];
        $matrix = new MatrixImmutable($data);

        $this->assertSame(2, $matrix->rows());
        $this->assertSame(2, $matrix->cols());

        $this->assertSame(1.0, $matrix->get(0, 0));
        $this->assertSame(4.0, $matrix->get(1, 1));

        $this->assertSame([1.0, 2.0], $matrix->row(0));
        $this->assertSame([2.0, 4.0], $matrix->column(1));
    }

    public function testInvalidConstruct(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MatrixImmutable([]);

        $this->expectException(\InvalidArgumentException::class);
        new MatrixImmutable([[]]);

        $this->expectException(\InvalidArgumentException::class);
        new MatrixImmutable([[1.0, 2.0], [3.0]]);
    }

    public function testOutOfBounds(): void
    {
        $matrix = new MatrixImmutable([[1.0, 2.0], [3.0, 4.0]]);

        $this->expectException(\OutOfBoundsException::class);
        $matrix->get(2, 0);

        $this->expectException(\OutOfBoundsException::class);
        $matrix->get(0, 2);

        $this->expectException(\OutOfBoundsException::class);
        $matrix->row(3);

        $this->expectException(\OutOfBoundsException::class);
        $matrix->column(5);
    }

    public function testTranspose(): void
    {
        $matrix = new MatrixImmutable([
            [1.0, 2.0, 3.0],
            [4.0, 5.0, 6.0],
        ]);

        $transposed = $matrix->transpose();

        $this->assertSame(3, $transposed->rows());
        $this->assertSame(2, $transposed->cols());
        $this->assertSame([1.0, 4.0], $transposed->row(0));
        $this->assertSame([2.0, 5.0], $transposed->row(1));
        $this->assertSame([3.0, 6.0], $transposed->row(2));
    }

    public function testAdd(): void
    {
        $a = new MatrixImmutable([
            [1.0, 2.0],
            [3.0, 4.0],
        ]);
        $b = new MatrixImmutable([
            [5.0, 6.0],
            [7.0, 8.0],
        ]);

        $sum = $a->add($b);

        $this->assertSame([
            [6.0, 8.0],
            [10.0, 12.0],
        ], $sum->toArray());
    }

    public function testAddDimensionMismatch(): void
    {
        $a = new MatrixImmutable([[1.0, 2.0]]);
        $b = new MatrixImmutable([[1.0, 2.0], [3.0, 4.0]]);

        $this->expectException(\InvalidArgumentException::class);
        $a->add($b);
    }

    public function testMultiply(): void
    {
        $a = new MatrixImmutable([
            [1.0, 2.0, 3.0],
            [4.0, 5.0, 6.0],
        ]);
        $b = new MatrixImmutable([
            [7.0, 8.0],
            [9.0, 10.0],
            [11.0, 12.0],
        ]);

        $product = $a->multiply($b);

        $expected = [
            [58.0, 64.0],
            [139.0, 154.0],
        ];

        $this->assertSame($expected, $product->toArray());
    }

    public function testMultiplyDimensionMismatch(): void
    {
        $a = new MatrixImmutable([[1.0, 2.0]]);
        $b = new MatrixImmutable([
            [1.0, 2.0],
            [3.0, 4.0],
            [5.0, 6.0],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $a->multiply($b);
    }

    public function testJsonSerialize(): void
    {
        $matrix = new MatrixImmutable([
            [1.0, 2.2],
            [3.0, 4.1],
        ]);

        $json = json_encode($matrix);
        $this->assertIsString($json);
        $this->assertJson($json);
        $this->assertSame([
            [1, 2.2],
            [3, 4.1],
        ], json_decode($json, true));
    }

    public function testToString(): void
    {
        $matrix = new MatrixImmutable([
            [1.0, 2.0],
            [3.0, 4.0],
        ]);

        $expected = "(1, 2)\n(3, 4)";
        $this->assertSame($expected, (string) $matrix);
    }

    /**
     * @param array<array<float>> $data
     *
     * @dataProvider dataConstructReindexes
     */
    public function testConstructReindexes(array $data): void
    {
        $matrix = new MatrixImmutable($data);

        $this->assertSame(1.0, $matrix->get(0, 0));
        $this->assertSame([1.0, 2.0], $matrix->row(0));
        $this->assertSame([[1.0, 2.0]], $matrix->toArray());
    }

    public static function dataConstructReindexes(): \Generator
    {
        yield 'non-list rows and columns' => [[5 => [1 => 1.0, 2 => 2.0]]];
        yield 'string keys' => [['a' => ['x' => 1.0, 'y' => 2.0]]];
    }

    public function testUnorderedKeysAreReadInKeyOrder(): void
    {
        $m = new MatrixImmutable([1 => [1 => 4.0, 0 => 3.0], 0 => [1 => 2.0, 0 => 1.0]]);

        $this->assertSame([[1.0, 2.0], [3.0, 4.0]], $m->toArray());
    }

    public function testStringKeysKeepInsertionOrder(): void
    {
        $m = new MatrixImmutable(['b' => ['y' => 1.0, 'x' => 2.0], 'a' => ['y' => 3.0, 'x' => 4.0]]);

        $this->assertSame([[1.0, 2.0], [3.0, 4.0]], $m->toArray());
    }
}
