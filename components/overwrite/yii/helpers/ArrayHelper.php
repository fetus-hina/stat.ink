<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace yii\helpers;

use Collator;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\InvalidArgumentException;

use function array_filter;
use function asort;
use function in_array;
use function intl_get_error_message;
use function is_array;
use function uasort;
use function usort;

use const SORT_FLAG_CASE;
use const SORT_NATURAL;
use const SORT_NUMERIC;
use const SORT_REGULAR;
use const SORT_STRING;

class ArrayHelper extends BaseArrayHelper
{
    /**
     * The collators of asortLocale() and compareLocale() by the locales
     *
     * @var array<string, Collator>
     */
    private static array $collators = [];

    /**
     * Returns the array without its null values, keeping the keys
     *
     * @template TKey of array-key
     * @template TValue
     * @param array<TKey, TValue|null> $array
     * @return array<TKey, TValue>
     */
    public static function withoutNulls(array $array): array
    {
        return array_filter($array, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Returns the array without the values that TypeHelper::isBlank() tells blank, keeping the keys
     *
     * Unlike array_filter() without a callback, 0, '0' and [] are kept.
     *
     * @template TKey of array-key
     * @template TValue
     * @param array<TKey, TValue|false|''|null> $array
     * @return array<TKey, TValue>
     */
    public static function withoutBlanks(array $array): array
    {
        return array_filter($array, static fn (mixed $value): bool => !TypeHelper::isBlank($value));
    }

    /**
     * @param array<mixed> $array
     * @return array<mixed>
     */
    public static function toFlatten(array $array): array
    {
        $result = [];
        foreach ($array as $value) {
            if (is_array($value)) {
                $result = static::merge(
                    $result,
                    static::toFlatten($value),
                );
            } else {
                $result[] = $value;
            }
        }

        return $result;
    }

    /**
     * Sorts the values with the callback, and returns them as a list
     *
     * @template T
     * @param array<T> $array
     * @param callable(T, T): int $callback
     * @return list<T>
     */
    public static function sort(array $array, callable $callback): array
    {
        usort($array, $callback);
        return $array;
    }

    /**
     * Sorts the values with the callback, keeping the keys
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param callable(T, T): int $callback
     * @return array<TKey, T>
     */
    public static function asort(array $array, callable $callback): array
    {
        uasort($array, $callback);
        return $array;
    }

    /**
     * Sorts the strings with the sort flags of asort(), keeping the keys
     *
     * SORT_LOCALE_STRING, which PHP 8.6 deprecates, is not supported; use asortLocale() instead.
     *
     * @template TKey of array-key
     * @param array<TKey, string> $array
     * @param int $flags SORT_REGULAR, SORT_NUMERIC, SORT_STRING or SORT_NATURAL, optionally with
     *                   SORT_FLAG_CASE for SORT_STRING and SORT_NATURAL
     * @return array<TKey, string>
     * @throws InvalidArgumentException if the flags are not supported
     */
    public static function asortStrings(array $array, int $flags = SORT_NATURAL): array
    {
        $supported = [
            SORT_REGULAR,
            SORT_NUMERIC,
            SORT_STRING,
            SORT_NATURAL,
            SORT_FLAG_CASE | SORT_STRING,
            SORT_FLAG_CASE | SORT_NATURAL,
        ];
        if (!in_array($flags, $supported, true)) {
            throw new InvalidArgumentException('Unsupported sort flags');
        }

        asort($array, $flags);
        return $array;
    }

    /**
     * Sorts the strings naturally in the order of the language, keeping the keys
     *
     * The order follows the collation of ICU (Collator), which replaces SORT_LOCALE_STRING: that
     * depends on the locale of the process (LC_COLLATE) instead of the language of the request. The
     * digits in the strings are compared as numbers ("item2" < "item10"), and every pair is compared
     * by ICU, so that the order does not depend on the order of the input.
     *
     * @template TKey of array-key
     * @param array<TKey, string> $array
     * @param string|null $locale the locale such as "ja-JP"; the language of the application when null
     * @return array<TKey, string>
     */
    public static function asortLocale(array $array, ?string $locale = null): array
    {
        if (!self::collator($locale)->asort($array, Collator::SORT_STRING)) {
            throw new RuntimeException(intl_get_error_message());
        }

        return $array;
    }

    /**
     * Compares the strings naturally in the order of the language, as the callback of a sort
     *
     * The order is the one of asortLocale().
     *
     * @param string|null $locale the locale such as "ja-JP"; the language of the application when null
     */
    public static function compareLocale(string $a, string $b, ?string $locale = null): int
    {
        $result = self::collator($locale)->compare($a, $b);
        if ($result === false) {
            throw new RuntimeException(intl_get_error_message());
        }

        return $result;
    }

    private static function collator(?string $locale): Collator
    {
        $locale ??= Yii::$app->language;
        return self::$collators[$locale] ??= self::createNaturalCollator($locale);
    }

    private static function createNaturalCollator(string $locale): Collator
    {
        $collator = new Collator($locale);
        if (!$collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON)) {
            throw new RuntimeException(intl_get_error_message());
        }

        return $collator;
    }
}
