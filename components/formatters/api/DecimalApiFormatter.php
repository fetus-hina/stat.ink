<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api;

use yii\web\JsExpression;

use function filter_var;
use function is_float;
use function sprintf;

use const FILTER_VALIDATE_FLOAT;

/**
 * Formats a decimal of one fractional digit, such as the numeric(n, 1) columns, as a number of JSON
 *
 * PDO gives the numeric columns of PostgreSQL as strings, which would be strings in JSON.
 */
final class DecimalApiFormatter
{
    public static function toJson(mixed $value): ?JsExpression
    {
        $value = filter_var($value, FILTER_VALIDATE_FLOAT);
        if (!is_float($value)) {
            return null;
        }

        return new JsExpression(sprintf('%.1f', $value));
    }
}
