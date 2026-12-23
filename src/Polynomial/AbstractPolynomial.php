<?php

namespace Guillaumetissier\Maths\Polynomial;

use Guillaumetissier\Maths\Number\Rational\RationalImmutable;
use Guillaumetissier\Maths\Number\Rational\RationalInterface;
use Guillaumetissier\Maths\StringParsable;

class AbstractPolynomial implements \Stringable, StringParsable, PolynomialInterface
{
    /**
     * @var RationalInterface[] indexed by degree, without gaps nor leading zeros; the zero polynomial is [0]
     */
    protected array $coefficients;

    /**
     * @param array<int> $integers
     * @param bool       $inverted if true, then [4, 1, 2, 3, 0, 0] => 4x^5 + x^4 + 2x^3 + 3x^2
     */
    public static function fromIntegers(array $integers, bool $inverted = true): static
    {
        $coefficients = array_map(
            static fn (int $i): RationalInterface => RationalImmutable::of($i),
            $integers
        );

        if ($inverted) {
            $coefficients = array_reverse($coefficients);
        }

        return new static($coefficients);
    }

    public static function parse(string $value): static
    {
        return new static(PolynomialParser::parse($value));
    }

    /**
     * @param array<RationalInterface> $coefficients
     */
    final protected function __construct(array $coefficients)
    {
        $this->coefficients = $this->normalizeCoefficients($coefficients);
    }

    public function deg(): int
    {
        if (empty($this->coefficients)) {
            return 0;
        }

        return max(array_keys($this->coefficients));
    }

    public function coef(int $degree): RationalInterface
    {
        return $this->coefficients[$degree] ?? RationalImmutable::zero();
    }

    public function dominantCoef(): RationalInterface
    {
        return $this->coef($this->deg());
    }

    public function __toString(): string
    {
        $display = [];
        $degree = $this->deg();
        for ($i = 0; $i <= $degree; ++$i) {
            $power = $degree - $i;

            if (null === ($coefficient = $this->coefficients[$power] ?? null)) {
                continue;
            }

            if (0 === $coefficient->compare(RationalImmutable::zero())) {
                continue;
            }

            if (0 === $coefficient->compare(RationalImmutable::of(1))) {
                $term = (0 < $power) ? '' : '1';
            } elseif (0 === $coefficient->compare(RationalImmutable::of(-1))) {
                $term = (0 < $power) ? '-' : '-1';
            } else {
                $term = (string) $coefficient;
            }

            if (0 < $power) {
                if (1 === $power) {
                    $term .= 'x';
                } else {
                    $term .= "x^$power";
                }
            }
            $display[] = $term;
        }

        return [] === $display ? '0' : implode(' + ', $display);
    }

    /**
     * @return array<RationalInterface>
     */
    protected function addition(PolynomialInterface $polynomial): array
    {
        $result = [];
        for ($i = 0; $i <= max($this->deg(), $polynomial->deg()); ++$i) {
            $result[$i] = $this->coef($i)->add($polynomial->coef($i));
        }

        return $this->normalizeCoefficients($result);
    }

    /**
     * @return array<RationalInterface>
     */
    protected function subtraction(PolynomialInterface $polynomial): array
    {
        $result = [];
        for ($i = 0; $i <= max($this->deg(), $polynomial->deg()); ++$i) {
            $result[$i] = $this->coef($i)->sub($polynomial->coef($i));
        }

        return $this->normalizeCoefficients($result);
    }

    /**
     * @return array<RationalInterface>
     */
    protected function multiplication(PolynomialInterface $multiplier): array
    {
        $result = [];
        for ($i = 0; $i <= $this->deg(); ++$i) {
            for ($j = 0; $j <= $multiplier->deg(); ++$j) {
                $m = $this->coef($i)->mul($multiplier->coef($j));
                if (isset($result[$i + $j])) {
                    $result[$i + $j] = $result[$i + $j]->add($m);
                } else {
                    $result[$i + $j] = $m;
                }
            }
        }

        return $this->normalizeCoefficients($result);
    }

    /**
     * @return array{
     *      quotient: array<RationalInterface>,
     *      remainder: array<RationalInterface>,
     * }
     */
    protected function division(PolynomialInterface $divisor): array
    {
        $dividendDegree = $this->deg();
        $divisorDegree = $divisor->deg();

        if ($dividendDegree < $divisorDegree) {
            return [
                'quotient' => $this->zeroPolynomial(),
                'remainder' => $this->coefficients,
            ];
        }

        $quotientDegree = $dividendDegree - $divisorDegree;
        $quotient = $this->zeroPolynomialOfDegree($quotientDegree);
        $remainder = $this->coefficients;

        for ($i = $dividendDegree; $i >= $divisorDegree; --$i) {
            $quotientCoef = $remainder[$i]->div($divisor->dominantCoef());
            $quotientIndex = $i - $divisorDegree;
            $quotient[$quotientIndex] = $quotientCoef;

            for ($j = 0; $j <= $divisorDegree; ++$j) {
                $remainder[$i - $divisorDegree + $j] = $remainder[$i - $divisorDegree + $j]->sub(
                    $quotientCoef->mul($divisor->coef($j))
                );
            }
        }

        return [
            'quotient' => $this->normalizeCoefficients($quotient),
            'remainder' => $this->normalizeCoefficients(array_slice($remainder, 0, $divisorDegree)),
        ];
    }

    /**
     * @return array<RationalInterface>
     */
    private function zeroPolynomial(): array
    {
        return [RationalImmutable::zero()];
    }

    /**
     * @return array<RationalInterface>
     */
    private function zeroPolynomialOfDegree(int $degree): array
    {
        return array_fill(0, $degree + 1, RationalImmutable::zero());
    }

    /**
     * @param array<RationalInterface> $coefficients
     *
     * @return array<RationalInterface>
     */
    private function normalizeCoefficients(array $coefficients): array
    {
        $degree = 0;
        foreach ($coefficients as $i => $coefficient) {
            if (!is_int($i)) {
                throw new \InvalidArgumentException('Polynomial coefficients must be indexed by degree.');
            }

            if (!$coefficient->isZero()) {
                $degree = max($degree, $i);
            }
        }

        $normalized = $this->zeroPolynomialOfDegree($degree);
        foreach ($normalized as $i => $zero) {
            $normalized[$i] = $coefficients[$i] ?? $zero;
        }

        return $normalized;
    }
}
