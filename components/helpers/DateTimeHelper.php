<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateInterval;
use DateMalformedStringException;
use DatePeriod;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use ValueError;
use Yii;
use app\components\helpers\dateTimeHelper\FormatTrait;

use function abs;
use function intdiv;
use function microtime;
use function sprintf;
use function time;
use function trim;

final class DateTimeHelper
{
    use FormatTrait;

    /**
     * The time the request started, as a Unix timestamp
     *
     * Falls back to the current time when $_SERVER['REQUEST_TIME'] is unavailable.
     */
    public static function requestTime(): int
    {
        // yii\web\Request has no accessor for it, and the console has no request component
        return TypeHelper::intOrNull($_SERVER['REQUEST_TIME'] ?? null) ?? time();
    }

    /**
     * The time the request started, as a Unix timestamp with microseconds
     *
     * Falls back to the current time when $_SERVER['REQUEST_TIME_FLOAT'] is unavailable.
     */
    public static function requestTimeFloat(): float
    {
        // yii\web\Request has no accessor for it, and the console has no request component
        return TypeHelper::floatOrNull($_SERVER['REQUEST_TIME_FLOAT'] ?? null) ?? microtime(true);
    }

    /**
     * Parses a date/time string as strtotime() does, in the default time zone unless the string has one
     *
     * Returns null where strtotime() returns false. A blank string is null too, while
     * new DateTimeImmutable('') would be the current time.
     * A string without an offset is in $timeZone when it is given.
     */
    public static function parse(?string $value, ?DateTimeZone $timeZone = null): ?DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value, $timeZone);
        } catch (DateMalformedStringException) {
            return null;
        }
    }

    /**
     * Returns the start of the day of a "Y-m-d" date in the time zone
     *
     * The start is 00:00, or the first time of the day when the clocks skip midnight.
     *
     * @throws ValueError if the value is not a valid date in the "Y-m-d" format
     */
    public static function startOfDay(string $value, DateTimeZone $timeZone): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timeZone);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new ValueError("The date is not in the Y-m-d format: {$value}");
        }

        return $date;
    }

    /**
     * Formats seconds as minutes and seconds, such as "4:05", or "-4:05" for negative seconds
     */
    public static function formatMinutesSeconds(int $seconds): string
    {
        $abs = abs($seconds);
        return sprintf('%s%d:%02d', $seconds < 0 ? '-' : '', intdiv($abs, 60), $abs % 60);
    }

    /**
     * Seconds from $start to $end, negative when $end is earlier
     *
     * Returns null when either cannot be parsed by parse().
     */
    public static function elapsedSeconds(?string $start, ?string $end): ?int
    {
        $start = self::parse($start);
        $end = self::parse($end);

        return $start !== null && $end !== null
            ? $end->getTimestamp() - $start->getTimestamp()
            : null;
    }

    /**
     * A Unix timestamp in the application's time zone, as date() formats it
     */
    public static function fromTimestamp(int $timestamp): DateTimeImmutable
    {
        return new DateTimeImmutable()
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone))
            ->setTimestamp($timestamp);
    }

    /**
     * Monday 00:00 of an ISO week in the application's time zone, as strtotime('2023-W49') gives it
     */
    public static function isoWeekStart(int $year, int $week): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(Yii::$app->timeZone))
            ->setISODate($year, $week, 1)
            ->setTime(0, 0, 0);
    }

    /**
     * The dates from $from to $to, both included, as Y-m-d strings
     *
     * @return list<string>
     */
    public static function dateRange(string $from, string $to): array
    {
        $utc = new DateTimeZone('Etc/UTC');
        $period = new DatePeriod(
            new DateTimeImmutable($from, $utc),
            new DateInterval('P1D'),
            new DateTimeImmutable($to, $utc),
            DatePeriod::INCLUDE_END_DATE,
        );

        $dates = [];
        foreach ($period as $date) {
            $dates[] = $date->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * 00:00 UTC on the first day of the UTC month of $time, moved by $monthOffset months
     */
    public static function utcMonthStart(DateTimeInterface $time, int $monthOffset = 0): DateTimeImmutable
    {
        $utc = DateTimeImmutable::createFromInterface($time)->setTimezone(new DateTimeZone('Etc/UTC'));

        return $utc
            ->setDate((int)$utc->format('Y'), (int)$utc->format('n') + $monthOffset, 1)
            ->setTime(0, 0, 0);
    }

    /**
     * The range of a relative term filter, from the start (included) to the end (excluded), in the time zone of $now
     *
     * "24h" is the 24 hours up to $now, "today" and "yesterday" are the calendar days.
     *
     * @param '24h'|'today'|'yesterday' $term
     * @return array{DateTimeImmutable, DateTimeImmutable}
     */
    public static function termRange(string $term, DateTimeImmutable $now): array
    {
        // Move the date at noon, which always exists, then go to the start of that day.
        // Where midnight is skipped for daylight saving time, the day starts at the first time that exists.
        $noon = $now->setTime(12, 0, 0);
        $oneDay = new DateInterval('P1D');
        $today = $noon->setTime(0, 0, 0);

        return match ($term) {
            '24h' => [$now->sub(new DateInterval('PT24H')), $now],
            'today' => [$today, $noon->add($oneDay)->setTime(0, 0, 0)],
            'yesterday' => [$noon->sub($oneDay)->setTime(0, 0, 0), $today],
        };
    }

    public static function now(): DateTimeImmutable
    {
        return self::fromTimestamp(self::requestTime());
    }

    public static function utcNow(): DateTimeImmutable
    {
        return self::now()->setTimezone(new DateTimeZone('Etc/UTC'));
    }

    public static function isoNow(): string
    {
        return self::isoString(self::now());
    }

    public static function isoUtcNow(): string
    {
        return self::isoString(self::utcNow());
    }

    private static function isoString(DateTimeInterface $ts): string
    {
        return $ts->format(DateTimeInterface::ATOM);
    }
}
