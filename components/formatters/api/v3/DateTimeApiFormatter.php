<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use DateTimeInterface;
use DateTimeZone;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use yii\base\InvalidArgumentException;

use function is_int;
use function is_string;

final class DateTimeApiFormatter
{
    /**
     * @return array<string, mixed>|null
     */
    public static function toJson(DateTimeInterface|int|string|null $value): ?array
    {
        $value = self::convert($value);
        return $value === null
            ? null
            : DateTimeFormatter::unixTimeToJsonArray($value, new DateTimeZone('Etc/UTC'));
    }

    private static function convert(DateTimeInterface|int|string|null $value): ?int
    {
        if ($value === null || is_int($value)) {
            return $value;
        } elseif ($value instanceof DateTimeInterface) {
            return $value->getTimestamp();
        } elseif (is_string($value)) {
            $t = DateTimeHelper::parse($value);
            if ($t !== null) {
                return $t->getTimestamp();
            }
        }

        throw new InvalidArgumentException();
    }
}
