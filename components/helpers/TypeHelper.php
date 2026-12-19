<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Stringable;
use TypeError;

use function array_filter;
use function array_map;
use function filter_var;
use function is_array;
use function is_finite;
use function is_float;
use function is_int;
use function is_numeric;
use function is_object;
use function is_scalar;
use function is_string;

use const ARRAY_FILTER_USE_KEY;
use const FILTER_FLAG_PATH_REQUIRED;
use const FILTER_VALIDATE_FLOAT;
use const FILTER_VALIDATE_INT;
use const FILTER_VALIDATE_URL;

final class TypeHelper
{
    private function __construct()
    {
    }

    public static function string(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            $value instanceof Stringable => (string)$value,
            default => throw new TypeError('The value is not a string'),
        };
    }

    public static function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) || $value instanceof Stringable ? (string)$value : null;
    }

    /**
     * Returns (string)$value for a scalar, Stringable or null, and '' otherwise
     */
    public static function stringOrEmpty(mixed $value): string
    {
        return self::stringOrNull($value) ?? '';
    }

    /**
     * Returns whether the value is null, false or '' (or a Stringable that gives ''), as $value == '' tells
     *
     * It replaces the loose comparison with '', which matches these values together, and only these:
     * 0, '0' and [] do not match it in PHP 8.
     *
     * @phpstan-assert-if-true =false|''|Stringable|null $value
     * @phpstan-assert-if-false !=(false|''|null) $value
     */
    public static function isBlank(mixed $value): bool
    {
        return $value === null
            || $value === false
            || $value === ''
            || ($value instanceof Stringable && (string)$value === '');
    }

    /**
     * Returns whether the value is blank as isBlank() tells, or an empty array
     *
     * It is for an input that may be a string or an array, such as a request parameter.
     * Unlike empty(), 0 and '0' are not empty.
     *
     * @phpstan-assert-if-true =false|''|array{}|Stringable|null $value
     * @phpstan-assert-if-false !=(false|''|array{}|null) $value
     */
    public static function isBlankOrEmptyArray(mixed $value): bool
    {
        return $value === [] || self::isBlank($value);
    }

    /**
     * Returns the string unless it is empty, and null for '', false and null
     *
     * It lets ?? give a default to an empty string or a failure: nonEmptyStringOrNull($value) ?? 'default'.
     * Unlike ?:, '0' is a string to keep.
     *
     * @return non-empty-string|null
     */
    public static function nonEmptyStringOrNull(string|false|null $value): ?string
    {
        return $value === '' || $value === false ? null : $value;
    }

    public static function int(mixed $value): int
    {
        $value = self::intOrNull($value);
        return match (true) {
            is_int($value) => $value,
            default => throw new TypeError('The value is not a integer value'),
        };
    }

    public static function intOrNull(mixed $value): ?int
    {
        if (is_int($value) || $value === null) {
            return $value;
        }

        $value = filter_var(self::stringOrNull($value), FILTER_VALIDATE_INT);
        return is_int($value) ? $value : null;
    }

    public static function float(mixed $value): float
    {
        $value = self::floatOrNull($value);
        return match (true) {
            is_float($value) => $value,
            default => throw new TypeError('The value is not a floating point value'),
        };
    }

    public static function floatOrNull(mixed $value): ?float
    {
        if (is_float($value) || $value === null) {
            return $value;
        }

        $value = filter_var(self::stringOrNull($value), FILTER_VALIDATE_FLOAT);
        return is_float($value) ? $value : null;
    }

    /**
     * Checks that the value is a finite number or null, keeping its representation
     *
     * Numeric strings are returned as they are, so that the precision of database values such as
     * NUMERIC results is kept.
     *
     * Unlike intOrNull() and floatOrNull(), which return null for values they cannot parse, this
     * throws TypeError for any value that is neither null nor a finite number (including NAN and
     * INF), so that unexpected data is not shown as missing.
     *
     * @return int|float|numeric-string|null
     * @throws TypeError
     */
    public static function numericOrNull(mixed $value): int|float|string|null
    {
        return match (true) {
            $value === null, is_int($value) => $value,
            is_float($value) && is_finite($value) => $value,
            is_string($value) && is_numeric($value) => $value,
            default => throw new TypeError('The value is not a numeric value'),
        };
    }

    public static function url(mixed $value): string
    {
        $value = filter_var(
            self::string($value),
            FILTER_VALIDATE_URL,
            FILTER_FLAG_PATH_REQUIRED,
        );
        return match (true) {
            is_string($value) => $value,
            default => throw new TypeError('The value is not a valid URL'),
        };
    }

    /**
     * @return array<mixed>
     */
    public static function array(mixed $value): array
    {
        return match (true) {
            is_array($value) => $value,
            default => throw new TypeError('The value is not an array'),
        };
    }

    /**
     * The elements of the array whose keys are strings, such as the attributes for Model::setAttributes()
     *
     * An integer key, which PHP also makes of a numeric string such as "0", names no attribute, so
     * setAttributes() ignores it anyway.
     *
     * @template T
     * @param array<T> $value
     * @return array<string, T>
     */
    public static function stringKeyed(array $value): array
    {
        return array_filter($value, is_string(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * The value if it is an array, or null
     *
     * @return array<mixed>|null
     */
    public static function arrayOrNull(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }

    /**
     * Checks that the value is an array whose elements are all instances of the class
     *
     * @template T of object
     * @param class-string<T> $class
     * @return array<T>
     */
    public static function arrayOf(mixed $value, string $class): array
    {
        return array_map(
            static fn (mixed $item): object => self::instanceOf($item, $class),
            self::array($value),
        );
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public static function instanceOf(mixed $value, string $class): object
    {
        return is_object($value) && $value instanceof $class
            ? $value
            : throw new TypeError('The value is unexpected object');
    }
}
