<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Yii;
use app\components\helpers\dateTimeHelper\FormatTrait;

use function microtime;
use function time;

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

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable()
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone))
            ->setTimestamp(self::requestTime());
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
