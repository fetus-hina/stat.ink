<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\knockout;

/**
 * The battles and the knockouts on a stage in a mode
 */
final readonly class KnockoutCount
{
    public function __construct(
        public int $battles,
        public int $knockouts,
    ) {
    }
}
