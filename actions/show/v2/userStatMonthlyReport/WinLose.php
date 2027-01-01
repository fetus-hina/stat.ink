<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatMonthlyReport;

/**
 * The battles and the wins of a group of modes in a month
 */
final readonly class WinLose
{
    public int $loses;

    public function __construct(
        public int $battles,
        public int $wins,
    ) {
        $this->loses = $battles - $wins;
    }
}
