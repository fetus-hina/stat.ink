<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\dlStats3;

use DateTimeImmutable;
use DateTimeZone;
use app\components\helpers\DateTimeHelper;

trait DateUtilTrait
{
    private static function startDay(): DateTimeImmutable
    {
        return new DateTimeImmutable()
            ->setTimezone(new DateTimeZone(self::TIMEZONE))
            ->setDate(2022, 9, 9)
            ->setTime(0, 0, 0);
    }

    private static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable()
            ->setTimezone(new DateTimeZone(self::TIMEZONE))
            ->setTimestamp(DateTimeHelper::requestTime())
            ->setTime(0, 0, 0);
    }
}
