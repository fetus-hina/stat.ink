<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\dailyReport;

/**
 * The battles of a day, in total and by lobby, rule, stage and weapon
 */
final readonly class Day
{
    /**
     * @param string $date The date in the time zone of the user, as YYYY-MM-DD
     * @param list<Row> $rows
     */
    public function __construct(
        public string $date,
        public Summary $summary,
        public array $rows,
    ) {
    }
}
