<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use app\models\SalmonSchedule3;

final class SalmonScheduleApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?SalmonSchedule3 $model): ?array
    {
        if ($model === null) {
            return null;
        }

        $tz = new DateTimeZone('Etc/UTC');

        return [
            'from' => new DateTimeImmutable($model->start_at)->setTimezone($tz)->format(DateTimeInterface::ATOM),
            'to' => new DateTimeImmutable($model->end_at)->setTimezone($tz)->format(DateTimeInterface::ATOM),
        ];
    }
}
