<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The battles, wins, kills and deaths of a user in a group of battles (a rule, a stage or a weapon)
 */
final readonly class WinKdStats
{
    /**
     * @param float|null $kills The average kills, null when no battle has them
     * @param float|null $deaths The average deaths, null when no battle has them
     */
    public function __construct(
        public int $battles,
        public int $wins,
        public ?float $kills,
        public ?float $killStddev,
        public ?float $deaths,
        public ?float $deathStddev,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query, with the columns named as the properties in snake case
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            battles: TypeHelper::int($row['battles'] ?? null),
            wins: TypeHelper::int($row['wins'] ?? null),
            kills: TypeHelper::floatOrNull($row['kills'] ?? null),
            killStddev: TypeHelper::floatOrNull($row['kill_stddev'] ?? null),
            deaths: TypeHelper::floatOrNull($row['deaths'] ?? null),
            deathStddev: TypeHelper::floatOrNull($row['death_stddev'] ?? null),
        );
    }
}
