<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

use function floor;
use function is_float;
use function sprintf;

final class DateTimeFormatter
{
    public static function unixTimeToString(mixed $unixtime, ?DateTimeZone $tz = null): string
    {
        $isFloat = is_float($unixtime);
        $datetime = self::createDateTimeFromFloatedUnixtime(TypeHelper::floatOrNull($unixtime) ?? 0.0);
        $datetime->setTimezone($tz ?? self::getDefaultTimeZone());
        return $datetime->format(
            $isFloat ? 'Y-m-d\TH:i:s.uP' : 'Y-m-d\TH:i:sP',
        );
    }

    public static function unixTimeToJsonTime(int $unixtime, ?DateTimeZone $tz = null): JsonTime
    {
        return new JsonTime(
            new DateTimeImmutable(sprintf('@%d', $unixtime)),
            $tz ?? self::getDefaultTimeZone(),
        );
    }

    /**
     * The same as unixTimeToJsonTime(), from a DateTimeInterface; null stays null
     *
     * @return ($time is null ? null : JsonTime)
     */
    public static function dateTimeToJsonTime(?DateTimeInterface $time, ?DateTimeZone $tz = null): ?JsonTime
    {
        return $time !== null
            ? new JsonTime($time, $tz ?? self::getDefaultTimeZone())
            : null;
    }

    private static function createDateTimeFromFloatedUnixtime(float $time): DateTime
    {
        $t1 = (int)floor($time); // time の整数部
        $t2 = $time - $t1; // time の小数部
        return TypeHelper::instanceOf(
            DateTime::createFromFormat(
                'U u',
                sprintf('%d %06d', $t1, (int)floor($t2 * 1000000)),
            ),
            DateTime::class,
        );
    }

    private static function getDefaultTimeZone(): DateTimeZone
    {
        //return new DateTimeZone(Yii::$app->timeZone);
        return new DateTimeZone('Etc/UTC');
    }
}
