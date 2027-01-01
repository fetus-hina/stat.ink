<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatMonthlyReport;

use DateTimeImmutable;

/**
 * The period of a monthly report and the months next to it
 */
final readonly class MonthDates
{
    /**
     * @param DateTimeImmutable $from The start of the month
     * @param DateTimeImmutable $to The last second of the month
     * @param DateTimeImmutable $queryUpperBound The latest time that can be reported (now)
     * @param DateTimeImmutable $queryLowerBound The earliest time that can be reported
     */
    public function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
        public DateTimeImmutable $nextMonth,
        public DateTimeImmutable $prevMonth,
        public DateTimeImmutable $queryUpperBound,
        public DateTimeImmutable $queryLowerBound,
    ) {
    }
}
