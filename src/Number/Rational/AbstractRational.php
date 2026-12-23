<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Number\Rational;

use Guillaumetissier\Maths\Exceptions\ConversionException;
use Guillaumetissier\Maths\Exceptions\InvalidTypeException;
use Guillaumetissier\Maths\Number\ComparableNumber;
use Guillaumetissier\Maths\Number\CompareTrait;
use Guillaumetissier\Maths\Number\Decimal\DecimalImmutable;
use Guillaumetissier\Maths\Number\Decimal\DecimalInterface;
use Guillaumetissier\Maths\Number\Helper\IntegerParser;
use Guillaumetissier\Maths\Number\Integer\IntegerImmutable;
use Guillaumetissier\Maths\Number\Integer\IntegerInterface;
use Guillaumetissier\Maths\Number\Real\RealImmutable;
use Guillaumetissier\Maths\Number\Real\RealInterface;
use Guillaumetissier\Maths\StringParsable;

/**
 * rational number (fraction).
 *
 * Represents a number as numerator / denominator,
 * always kept in reduced form with a positive denominator.
 */
abstract class AbstractRational implements RationalInterface, \JsonSerializable, StringParsable
{
    use CompareTrait;

    protected int $numerator;

    protected int $denominator;

    final protected function __construct(int $numerator, int $denominator)
    {
        if (0 === $denominator) {
            throw new \InvalidArgumentException('Denominator cannot be zero.');
        }

        $this->canonicalize($numerator, $denominator);
    }

    public static function zero(): static
    {
        return new static(0, 1);
    }

    public static function of(int $numerator, int $denominator = 1): static
    {
        return new static($numerator, $denominator);
    }

    public static function parse(string $value): static
    {
        $value = trim($value);

        if (preg_match('#^(-?\d+)\s*/\s*(-?\d+)$#', $value, $matches)) {
            return new static(self::parseInteger($matches[1]), self::parseInteger($matches[2]));
        }

        if (preg_match('#^(-?\d+)\.(\d+)$#', $value, $matches)) {
            $fraction = rtrim($matches[2], '0');

            // 10 ** 19 does not fit in a 64-bit integer.
            if (strlen($fraction) >= strlen((string) PHP_INT_MAX)) {
                throw new \InvalidArgumentException(sprintf('Rational string "%s" has too many decimals.', $value));
            }

            return new static(self::parseInteger($matches[1].$fraction), 10 ** strlen($fraction));
        }

        if (preg_match('#^-?\d+$#', $value)) {
            return new static(self::parseInteger($value), 1);
        }

        throw new \InvalidArgumentException(sprintf('Invalid rational string "%s".', $value));
    }

    public static function fromFloat(float $value, int $precision = 10): static
    {
        if (!is_finite($value)) {
            throw new \InvalidArgumentException('Float value must be finite.');
        }

        $factor = 10 ** $precision;
        $numerator = round($value * $factor);

        // (float) PHP_INT_MAX rounds up to 2^63, and -2^63 has no integer absolute value.
        if ($numerator >= (float) PHP_INT_MAX || $numerator <= (float) PHP_INT_MIN) {
            throw new \InvalidArgumentException('Float value is too large for the given precision.');
        }

        return new static((int) $numerator, $factor);
    }

    public function numerator(): int
    {
        return $this->numerator;
    }

    public function denominator(): int
    {
        return $this->denominator;
    }

    public function isZero(): bool
    {
        return 0 === $this->numerator;
    }

    /**
     * @throws InvalidTypeException
     */
    public function compare(ComparableNumber $other): int
    {
        if ($other instanceof IntegerInterface || $other instanceof DecimalInterface) {
            return $this->compareRationals($this, $other->toRational());
        }

        if ($other instanceof RationalInterface) {
            return $this->compareRationals($this, $other);
        }

        if ($other instanceof RealInterface) {
            return $this->compareReals($this->toReal(), $other);
        }

        throw InvalidTypeException::cannotBeComparedTo($other);
    }

    public function toInteger(): IntegerImmutable
    {
        if (1 !== $this->denominator) {
            throw new ConversionException('int');
        }

        return IntegerImmutable::of($this->numerator);
    }

    public function toDecimal(): DecimalImmutable
    {
        if (!$this->isDecimal()) {
            throw new ConversionException('decimal');
        }

        $den = $this->denominator;
        $scale2 = 0;
        $scale5 = 0;
        while (0 === $den % 2) {
            $den /= 2;
            ++$scale2;
        }
        while (0 === $den % 5) {
            $den /= 5;
            ++$scale5;
        }
        $scale = max($scale2, $scale5);
        $value = $this->numerator * 2 ** ($scale - $scale2) * 5 ** ($scale - $scale5);

        if (!is_int($value)) {
            throw new ConversionException('decimal');
        }

        return DecimalImmutable::of($value, $scale);
    }

    public function toRational(): RationalImmutable
    {
        return new RationalImmutable($this->numerator, $this->denominator);
    }

    public function toReal(): RealImmutable
    {
        // TODO: Implement toReal() method.
        return RealImmutable::parse((string) $this);
    }

    public function isDecimal(): bool
    {
        $den = $this->denominator;
        while (0 === $den % 2) {
            $den /= 2;
        }
        while (0 === $den % 5) {
            $den /= 5;
        }

        return 1 === $den;
    }

    public function toInt(): int
    {
        if (1 !== $this->denominator) {
            throw new \LogicException('Cannot be converted to integer.');
        }

        return $this->numerator;
    }

    public function toFloat(): float
    {
        return floatval($this->numerator / $this->denominator);
    }

    public function __toString(): string
    {
        if (1 === $this->denominator) {
            return (string) $this->numerator;
        }

        return $this->numerator.'/'.$this->denominator;
    }

    public function jsonSerialize(): string
    {
        return (string) $this;
    }

    protected function canonicalize(int $numerator, int $denominator): static
    {
        if ($denominator < 0) {
            $numerator = -$numerator;
            $denominator = -$denominator;
        }

        $gcd = self::gcd(abs($numerator), $denominator);

        $this->numerator = intdiv($numerator, $gcd);
        $this->denominator = intdiv($denominator, $gcd);

        return $this;
    }

    /**
     * PHP_INT_MIN is rejected: its absolute value, needed to reduce the fraction, does not fit in an int.
     */
    private static function parseInteger(string $value): int
    {
        $integer = IntegerParser::parse($value);

        if (PHP_INT_MIN === $integer) {
            throw new \InvalidArgumentException(sprintf('Integer string "%s" is out of range.', $value));
        }

        return $integer;
    }

    private static function gcd(int $a, int $b): int
    {
        while (0 !== $b) {
            [$a, $b] = [$b, $a % $b];
        }

        return $a;
    }
}
