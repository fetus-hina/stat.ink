<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use Override;

/**
 * A term from its first second to its last second, encoded to JSON as {"s": <JsonTime>, "e": <JsonTime>}
 */
final readonly class JsonTerm implements JsonSerializable
{
    public function __construct(
        public JsonTime $s,
        public JsonTime $e,
    ) {
    }

    /**
     * Takes the half-open term [$start, $end): the last second is one second before $end
     */
    public static function fromHalfOpen(
        DateTimeInterface $start,
        DateTimeInterface $end,
        ?DateTimeZone $tz = null,
    ): self {
        return new self(
            DateTimeFormatter::dateTimeToJsonTime($start, $tz),
            DateTimeFormatter::dateTimeToJsonTime(
                DateTimeImmutable::createFromInterface($end)->sub(new DateInterval('PT1S')),
                $tz,
            ),
        );
    }

    /**
     * @return array{s: array{time: int, iso8601: string}, e: array{time: int, iso8601: string}}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            's' => $this->s->jsonSerialize(),
            'e' => $this->e->jsonSerialize(),
        ];
    }
}
