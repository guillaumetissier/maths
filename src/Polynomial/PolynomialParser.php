<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Polynomial;

use Guillaumetissier\Maths\Exceptions\InvalidPolynomialException;
use Guillaumetissier\Maths\Number\Helper\IntegerParser;
use Guillaumetissier\Maths\Number\Rational\RationalImmutable;

class PolynomialParser
{
    /**
     * Parse une chaîne représentant un polynôme en tableau de coefficients.
     *
     * @param string $string Polynomial in the form : "2x^2 + 3x - 5"
     *
     * @return array<RationalImmutable> Coefficients indexés par degré [a0, a1, a2, ...] où P(x) = a0 + a1*x + a2*x² + ...
     *
     * @throws InvalidPolynomialException if invalid syntax
     */
    public static function parse(string $string): array
    {
        if (empty($string)) {
            return [];
        }

        // Spaces are dropped below: "2 3x" must not become "23x". A trailing "+" lacks a term.
        if (preg_match('#\d\s+\d|\+\s*$#', $string)) {
            throw new InvalidPolynomialException("Terme invalide: '$string'");
        }

        $result = [];
        $coefficients = [];
        $string = self::normalize($string);
        $terms = self::extractTerms($string);

        /* @var RationalImmutable[] $coefficients */
        foreach ($terms as $term) {
            ['coefficient' => $coef, 'degree' => $deg] = self::parseTerm($term);

            if (isset($coefficients[$deg])) {
                try {
                    $coefficients[$deg] = $coefficients[$deg]->add($coef);
                } catch (\TypeError $e) {
                    // Integer overflow: PHP turned the sum into a float.
                    throw new InvalidPolynomialException("Terme invalide: '$term'", 0, $e);
                }
            } else {
                $coefficients[$deg] = $coef;
            }
        }

        $maxDegree = empty($coefficients) ? 0 : max(array_keys($coefficients));

        for ($i = 0; $i <= $maxDegree; ++$i) {
            $result[$i] = $coefficients[$i] ?? RationalImmutable::of(0);
        }

        return $result;
    }

    private static function normalize(string $string): string
    {
        $string = (string) preg_replace('/\s+/', '', $string);
        $string = str_replace([',', '**', '-', '++', 'X', '-x'], ['.', '^', '+-', '+', 'x', '-1x'], $string);

        return ltrim($string, '+');
    }

    /**
     * @return string[]
     */
    private static function extractTerms(string $string): array
    {
        if (empty($string)) {
            return [];
        }
        $terms = explode('+', $string);

        return array_filter($terms, fn ($term) => '' !== $term);
    }

    /**
     * @return array{
     *     coefficient: RationalImmutable,
     *     degree: int
     * }
     *
     * @throws InvalidPolynomialException
     */
    private static function parseTerm(string $term): array
    {
        // Pattern to capture coefficient and degree from term: [coefficient][. or *][x][^degree]
        // example : -3.4*x^2
        // 1 => -3.4 => coef
        // 2 => x
        // 3 => 2 => degree
        // A separator needs a coefficient before it, and a degree needs x. "2." is accepted as a constant.
        $pattern = '#^(-?\d+(?:[./]\d+)?)?(?:(?:(?<=\d)[.*])?(x)(?:\^(\d+))?|(?<=\d)\.)?$#';

        if (!preg_match($pattern, $term, $matches)) {
            throw new InvalidPolynomialException("Terme invalide: '$term'");
        }

        $coefficient = $matches[1] ?? '';
        $defaultDegree = isset($matches[2]) ? 1 : 0;

        try {
            return [
                'coefficient' => '' === $coefficient ? RationalImmutable::of(1) : RationalImmutable::parse($coefficient),
                'degree' => isset($matches[3]) ? IntegerParser::parse($matches[3]) : $defaultDegree,
            ];
        } catch (\InvalidArgumentException $e) {
            throw new InvalidPolynomialException("Terme invalide: '$term'", 0, $e);
        }
    }
}
