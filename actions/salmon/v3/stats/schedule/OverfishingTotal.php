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
 * The best total golden eggs of a user in the jobs of a schedule, by the number of night waves at most
 */
final readonly class OverfishingTotal
{
    /**
     * @param int|null $total3Night The best total with up to three night waves, null without jobs
     */
    public function __construct(
        public ?int $total3Night,
        public ?int $total2Night,
        public ?int $total1Night,
        public ?int $total0Night,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            total3Night: TypeHelper::intOrNull($row['total_3_night'] ?? null),
            total2Night: TypeHelper::intOrNull($row['total_2_night'] ?? null),
            total1Night: TypeHelper::intOrNull($row['total_1_night'] ?? null),
            total0Night: TypeHelper::intOrNull($row['total_0_night'] ?? null),
        );
    }
}
