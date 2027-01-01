<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\festpower2;

/**
 * The battles with a difference of the estimated Splatfest powers of the teams
 *
 * The property names are those the view reads.
 */
final readonly class PowerDiffRow
{
    /**
     * @param int $higher_wins The battles that the team with the higher power won
     * @param int $mistake_battles The battles in the period when the powers were mistaken
     * @param int $mistake_higher_wins The battles of $mistake_battles that the team with the higher
     *   power won
     */
    public function __construct(
        public int $diff,
        public int $battles,
        public int $higher_wins,
        public int $mistake_battles,
        public int $mistake_higher_wins,
    ) {
    }
}
