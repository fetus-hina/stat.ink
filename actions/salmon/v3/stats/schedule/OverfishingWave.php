<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The best golden eggs of a user in a wave of an event and a water level
 */
final readonly class OverfishingWave
{
    /**
     * @param int $eventId -1 for no event
     */
    public function __construct(
        public int $eventId,
        public int $tideId,
        public int $goldenEggs,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            eventId: TypeHelper::int($row['event_id'] ?? null),
            tideId: TypeHelper::int($row['tide_id'] ?? null),
            goldenEggs: TypeHelper::int($row['golden_eggs'] ?? null),
        );
    }
}
