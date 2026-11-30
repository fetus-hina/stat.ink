<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace yii\helpers;

use yii\base\InvalidArgumentException;

use function asort;
use function in_array;
use function is_array;
use function uasort;
use function usort;

use const SORT_FLAG_CASE;
use const SORT_LOCALE_STRING;
use const SORT_NATURAL;
use const SORT_NUMERIC;
use const SORT_REGULAR;
use const SORT_STRING;

class ArrayHelper extends BaseArrayHelper
{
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
     * @template TKey of array-key
     * @param array<TKey, string> $array
     * @param int $flags SORT_REGULAR, SORT_NUMERIC, SORT_STRING, SORT_LOCALE_STRING or SORT_NATURAL,
     *                   optionally with SORT_FLAG_CASE for SORT_STRING and SORT_NATURAL
     * @return array<TKey, string>
     * @throws InvalidArgumentException if the flags are not supported
     */
    public static function asortStrings(array $array, int $flags = SORT_NATURAL): array
    {
        $supported = [
            SORT_REGULAR,
            SORT_NUMERIC,
            SORT_STRING,
            SORT_LOCALE_STRING,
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
}
