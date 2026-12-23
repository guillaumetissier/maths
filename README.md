# Maths

A lightweight, object-oriented mathematics library for PHP: exact numbers (integers, decimals, rationals), polynomials, vectors and matrices, each with a mutable and an immutable version.

## Installation

```bash
composer require guillaumetissier/maths
```

Requires PHP 8.1 or higher.

## Quick start

```php
use Guillaumetissier\Maths\Number\Decimal\DecimalImmutable;
use Guillaumetissier\Maths\Number\Rational\RationalImmutable;
use Guillaumetissier\Maths\Polynomial\PolynomialImmutable;

// No floating-point error: 0.1 + 0.2 is exactly 0.3
echo DecimalImmutable::parse('0.1')->add(DecimalImmutable::parse('0.2')); // 0.3

echo RationalImmutable::of(2, 3)->add(RationalImmutable::of(3, 4)); // 17/12

echo PolynomialImmutable::parse('x + 1')->mul(PolynomialImmutable::parse('x + 2')); // x^2 + 3x + 2
```

## Mutable or immutable

| Type       | Mutable      | Immutable             |
|------------|--------------|-----------------------|
| Integer    | `Integer`    | `IntegerImmutable`    |
| Decimal    | `Decimal`    | `DecimalImmutable`    |
| Rational   | `Rational`   | `RationalImmutable`   |
| Polynomial | `Polynomial` | `PolynomialImmutable` |
| Vector     | `Vector`     | `VectorImmutable`     |
| Matrix     | `Matrix`     | `MatrixImmutable`     |

Both versions have the same methods. Operations on a mutable object change it and return it; operations on an immutable object return a new one.

```php
use Guillaumetissier\Maths\Number\Integer\Integer;
use Guillaumetissier\Maths\Number\Integer\IntegerImmutable;

$mutable = Integer::of(2);
$mutable->add(Integer::of(3));
echo $mutable; // 5

$immutable = IntegerImmutable::of(2);
$sum = $immutable->add(IntegerImmutable::of(3));
echo $immutable; // 2
echo $sum; // 5
```

## Numbers

Numbers are created with `of()` or `parse()`, and share the methods `add()`, `sub()`, `mul()`, `div()`, `abs()`, `neg()` and `compare()`.

```php
use Guillaumetissier\Maths\Number\Decimal\DecimalImmutable;
use Guillaumetissier\Maths\Number\Integer\IntegerImmutable;
use Guillaumetissier\Maths\Number\Rational\RationalImmutable;

// Integer: div() is an integer division
echo IntegerImmutable::of(7)->div(IntegerImmutable::of(2)); // 3

// Decimal: value and scale, 125 / 10^2
$decimal = DecimalImmutable::of(125, 2);
echo $decimal; // 1.25
echo $decimal->value(); // 125
echo $decimal->scale(); // 2

// Rational: always reduced, with a positive denominator
$rational = RationalImmutable::of(6, -8);
echo $rational; // -3/4
echo $rational->numerator(); // -3
echo $rational->denominator(); // 4
echo $rational->toFloat(); // -0.75
echo RationalImmutable::fromFloat(0.125); // 1/8
```

### Mixing and converting types

An operation accepts any number type and converts it to the type of the object it is called on. `compare()` returns `-1`, `0` or `1`.

```php
use Guillaumetissier\Maths\Exceptions\ConversionException;
use Guillaumetissier\Maths\Number\Decimal\DecimalImmutable;
use Guillaumetissier\Maths\Number\Integer\IntegerImmutable;
use Guillaumetissier\Maths\Number\Rational\RationalImmutable;

$half = RationalImmutable::of(1, 2);

echo DecimalImmutable::parse('2.5')->add($half); // 3
echo $half->add(IntegerImmutable::of(1)); // 3/2
echo $half->compare(DecimalImmutable::parse('0.75')); // -1
echo $half->toDecimal(); // 0.5

try {
    RationalImmutable::of(1, 3)->toDecimal(); // 1/3 has no finite decimal form
} catch (ConversionException $e) {
    echo $e->getMessage(); // Cannot convert to 'decimal'
}
```

For the same reason, `Decimal::div()` throws a `ConversionException` when the result is not a finite decimal. Use a `Rational` in that case.

### Formats accepted by `parse()`

| Type       | Accepted                                 | Rejected (examples)              |
|------------|------------------------------------------|----------------------------------|
| Integer    | `42`, `-42`                              | `+42`, `4.2`, an empty string    |
| Decimal    | `1.5`, `-1.5`, `+1.5`, `.5`, `5.`        | `1e3`, `1,5`, an empty string    |
| Rational   | `3/4`, `-3 / 4`, `3/-4`, `0.75`, `2`     | `.5`, `1 . 5`, a zero denominator |
| Polynomial | See [Polynomials](#polynomials)          | `2^3`, `2x +`, `2 3x`            |

Whitespace around the string is ignored. Numbers throw an `\InvalidArgumentException` for an invalid string, polynomials an `InvalidPolynomialException`.

## Polynomials

Coefficients are rational numbers, so divisions are exact.

```php
use Guillaumetissier\Maths\Polynomial\PolynomialImmutable;

$p = PolynomialImmutable::parse('2x^2 - 3x + 1/2');
echo $p->deg(); // 2
echo $p->coef(1); // -3
echo $p->dominantCoef(); // 2

// From integers: highest degree first, or lowest first with false
echo PolynomialImmutable::fromIntegers([1, 0, -1]); // x^2 + -1
echo PolynomialImmutable::fromIntegers([1, 2, 3], false); // 3x^2 + 2x + 1

// Euclidean division
$a = PolynomialImmutable::parse('x^2 + 1');
$b = PolynomialImmutable::parse('x - 1');
echo $a->div($b); // x + 1
echo $a->mod($b); // 2
```

`parse()` accepts terms in any order, `*` between the coefficient and `x`, `**` for powers, and decimal or fractional coefficients:

```php
use Guillaumetissier\Maths\Polynomial\PolynomialImmutable;

echo PolynomialImmutable::parse('1 + 2*x**2'); // 2x^2 + 1
echo PolynomialImmutable::parse('0.5x + 1/3'); // 1/2x + 1/3
```

## Vectors

```php
use Guillaumetissier\Maths\Vector\VectorImmutable;

$u = VectorImmutable::fromArray([3, 4]);
$v = VectorImmutable::fromArray([1, 2]);

echo $u->add($v); // (4, 6)
echo $u->subtract($v); // (2, 2)
echo $u->scale(2); // (6, 8)
echo $u->dot($v); // 11
echo $u->norm(); // 5
echo $u->normalize(); // (0.6, 0.8)
echo $u->get(0); // 3
echo $u->dimension(); // 2
echo VectorImmutable::zero(3); // (0, 0, 0)

// Components are floats: compare with a tolerance (1e-10 by default)
var_dump($u->equals(VectorImmutable::fromArray([3, 4.001]), 0.01)); // bool(true)
```

## Matrices

```php
use Guillaumetissier\Maths\Matrix\MatrixImmutable;

$a = new MatrixImmutable([[1, 2, 3], [4, 5, 6]]);
echo $a->rows(); // 2
echo $a->cols(); // 3
echo $a->get(1, 2); // 6

echo json_encode($a->transpose()); // [[1,4],[2,5],[3,6]]
echo json_encode($a->add(MatrixImmutable::ones(2, 3))->toArray()); // [[2,3,4],[5,6,7]]
echo json_encode($a->multiply($a->transpose())); // [[14,32],[32,77]]
echo json_encode($a->column(0)); // [1,4]
```

## Limits

- Integers, decimals and rationals are stored in PHP integers. An operation whose result does not fit throws a `\TypeError`.
- Dividing by zero throws a `DivisionByZeroException` for integers, and PHP's `\DivisionByZeroError` for decimals, rationals and polynomials.
- `RealImmutable` is a placeholder: its operations throw a `NotYetImplementedException`.

## Development

```bash
composer install
composer test   # PHPUnit
composer stan   # PHPStan, level max
composer cs     # fix the code style with PHP CS Fixer
```

## License

[MIT](LICENSE)
