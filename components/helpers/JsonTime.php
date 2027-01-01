<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use Override;

use function sprintf;

/**
 * A point in time, encoded to JSON as {"time": <unix time>, "iso8601": <string>}
 *
 * Both values come from the one instant it holds, in seconds, in the timezone given when it is created.
 * DateTimeFormatter::unixTimeToJsonTime() and dateTimeToJsonTime() create it in the default timezone.
 */
final readonly class JsonTime implements JsonSerializable
{
    private DateTimeImmutable $time;

    /**
     * Drops the fraction of a second of $time
     */
    public function __construct(DateTimeInterface $time, DateTimeZone $tz)
    {
        $this->time = new DateTimeImmutable(sprintf('@%d', $time->getTimestamp()))
            ->setTimezone($tz);
    }

    public function time(): int
    {
        return $this->time->getTimestamp();
    }

    public function iso8601(): string
    {
        return $this->time->format(DateTimeInterface::ATOM);
    }

    /**
     * @return array{time: int, iso8601: string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'time' => $this->time(),
            'iso8601' => $this->iso8601(),
        ];
    }
}
