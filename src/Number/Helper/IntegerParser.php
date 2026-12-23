<?php

declare(strict_types=1);

namespace Guillaumetissier\Maths\Number\Helper;

/**
 * @internal
 */
final class IntegerParser
{
    /**
     * Unlike an (int) cast, never truncates the string nor clamps its value.
     *
     * @throws \InvalidArgumentException if the string is not an integer or does not fit in an int
     */
    public static function parse(string $value): int
    {
        if (!preg_match('#^([+-]?)0*(\d+)$#D', $value, $matches)) {
            throw new \InvalidArgumentException(sprintf('Invalid integer string "%s".', $value));
        }

        $integer = (int) $value;
        $sign = '-' === $matches[1] && '0' !== $matches[2] ? '-' : '';

        if ($sign.$matches[2] !== (string) $integer) {
            throw new \InvalidArgumentException(sprintf('Integer string "%s" is out of range.', $value));
        }

        return $integer;
    }
}
