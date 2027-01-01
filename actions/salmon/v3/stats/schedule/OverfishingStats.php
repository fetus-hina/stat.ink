<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use function array_filter;
use function array_values;

/**
 * The overfishing stats of a user in a schedule: the best totals and the best waves
 */
final readonly class OverfishingStats
{
    /**
     * @param list<OverfishingWave> $waves
     */
    public function __construct(
        public OverfishingTotal $total,
        public array $waves,
    ) {
    }

    /**
     * Returns the waves of an event
     *
     * @param int|null $eventId null for no event
     * @return list<OverfishingWave>
     */
    public function wavesOfEvent(?int $eventId): array
    {
        $eventId ??= -1;

        return array_values(
            array_filter($this->waves, static fn (OverfishingWave $wave): bool => $wave->eventId === $eventId),
        );
    }
}
