<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatGachi;

/**
 * The current rank of a user
 */
final readonly class UserRankStat
{
    /**
     * @param string $rank The translated name of the rank
     */
    public function __construct(
        public string $rank,
        public int $rankExp,
    ) {
    }
}
