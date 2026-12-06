<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\db;

/**
 * The upper bounds of the integer columns of PostgreSQL, for the max of an integer validator
 */
final class IntegerRange
{
    /**
     * The largest value of INTEGER
     */
    public const int INTEGER_MAX = 0x7fffffff;

    /**
     * The largest value of BIGINT that an integer validator can tell from a larger one
     *
     * The validator compares a numeric string beyond PHP_INT_MAX as a float, and 2^63 as a float
     * equals PHP_INT_MAX; this is the largest integer below it that a float can represent.
     */
    public const int BIGINT_MAX = 0x7ffffffffffffbff;
}
