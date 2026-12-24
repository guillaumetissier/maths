# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- README: installation, usage of every type, formats accepted by `parse()` and known limits.
- GitHub Actions workflow, on every pull request and every push to `main`: PHPUnit on PHP 8.1 to 8.5 (plus lowest dependencies on PHP 8.1), PHPStan and PHP CS Fixer.

### Changed

- Security: `SECURITY.md` (0.4.x supported, private reporting through GitHub), Dependabot updates for the Composer
  dependencies and the GitHub Actions, and a `composer audit` step in CI. The actions are pinned to commit hashes, with
  `actions/checkout` 7 instead of 4.

## [0.4.0] - 2026-12-23

### Changed

- **Breaking:** `parse()` now rejects invalid strings instead of silently returning a wrong number.
  - `Decimal` throws an `\InvalidArgumentException` for strings such as `abc`, `1.2.3`, `1e3` or an empty string. `.5`, `5.` and `+1.5` are still accepted.
  - `Rational` throws an `\InvalidArgumentException` for strings such as `1.-5` or `1 . 5`.
  - `Polynomial` throws an `InvalidPolynomialException` for strings such as `2^3`, `.`, `2*`, `*x`, `2x +` or `2 3x`. Spaces between digits are rejected too (`1 000x`).
- **Breaking:** `parse()` now throws when a number does not fit in a PHP integer, instead of clamping it to `PHP_INT_MAX` or failing with a `\TypeError`.
- **Breaking:** `Polynomial::parse()` throws an `InvalidPolynomialException` instead of an `\InvalidArgumentException` for a zero denominator (`1/0x`).

### Fixed

- `parse()` failed or returned a wrong value for decimals with many trailing zeros (`1.50000000000000000000000`).

## [0.3.2] - 2026-12-23

### Fixed

- Polynomial parsing: a zero coefficient (`0x^2`) was read as 1, and `x^0` was read as `x`.
- Polynomial degree was wrong when the highest terms cancelled out or were zero, which could make a later division fail.
- `div()` and `mod()` crashed on the zero polynomial and on polynomials built from sparse coefficients.
- `fromIntegers()` now throws an `\InvalidArgumentException` when a coefficient has a non-integer key.
- The zero polynomial is now displayed as `0` instead of an empty string.
- `Decimal::parse()` returned a wrong value when the string had trailing whitespace.
- Decimals created with a negative scale were displayed incorrectly; they are now stored with a zero scale (`Decimal::of(5, -2)` has value 500).
- `Rational::toDecimal()` and `Rational::fromFloat()` returned a wrong value on integer overflow (for `fromFloat()`, from about 9.2e8 at the default precision); they now throw a `ConversionException` and an `\InvalidArgumentException` respectively.
- `Rational::toInteger()` and `Rational::toDecimal()` now throw the documented `ConversionException` (still a `\LogicException`).
- Matrices built from arrays with non-sequential keys crashed on access; integer keys are read in key order.
- `Gcd::calculate()` could return a negative number.
