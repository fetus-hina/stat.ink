<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Yii;
use app\components\helpers\dateTimeHelper\FormatTrait;

use function microtime;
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
     */
    public static function parse(?string $value): ?DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (DateMalformedStringException) {
            return null;
        }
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
