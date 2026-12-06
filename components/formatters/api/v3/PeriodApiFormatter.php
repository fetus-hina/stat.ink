<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use DateTimeZone;
use app\components\helpers\DateTimeFormatter;

final class PeriodApiFormatter
{
    /**
     * @return array<string, mixed>|null
     */
    public static function toJson(?int $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $t = $value * 7200;
        $tz = new DateTimeZone('Etc/UTC');

        return [
            'period' => $value,
            'from' => DateTimeFormatter::unixTimeToString($t, $tz),
            'to' => DateTimeFormatter::unixTimeToString($t + 7200, $tz),
        ];
    }
}
