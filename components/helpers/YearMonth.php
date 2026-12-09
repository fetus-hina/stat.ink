<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

use function intval;
use function preg_match;

final class YearMonth
{
    public static function fromDateString(string $dateString): int
    {
        return self::fromDateTime(new DateTimeImmutable($dateString));
    }

    public static function fromDateTime(DateTimeInterface $dt): int
    {
        return (int)(new DateTimeImmutable('@' . $dt->getTimestamp()))
            ->setTimezone(new DateTimeZone('Etc/UTC'))
            ->format('Ym');
    }

    /**
     * Converts a "YYYY-MM" string to the year-month number (YYYYMM)
     *
     * Returns null when the string is not a year and a valid month.
     */
    public static function fromYearMonthString(string $value): ?int
    {
        if (preg_match('/\A(\d{4})-(\d{2})\z/', $value, $match) !== 1) {
            return null;
        }

        $month = intval($match[2], 10);
        return $month >= 1 && $month <= 12
            ? intval($match[1], 10) * 100 + $month
            : null;
    }

    private function __construct()
    {
    }
}
