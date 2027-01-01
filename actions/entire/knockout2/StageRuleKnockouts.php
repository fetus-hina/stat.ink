<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\knockout2;

use TypeError;
use app\actions\entire\knockout\KnockoutCount;
use app\components\helpers\TypeHelper;

use function round;

/**
 * The knockouts on a stage in a mode of Splatoon 2
 */
final readonly class StageRuleKnockouts
{
    /**
     * A battle without a knockout ends at 5 minutes
     */
    private const int BATTLE_SECONDS = 300;

    /**
     * @param float|null $avgGameTime The average seconds of the battles, or null without battles
     * @param float|null $avgKnockoutTime The average seconds of the battles that ended with a
     *                                    knockout, or null without such battles
     */
    public function __construct(
        public string $rule,
        public string $map,
        public KnockoutCount $count,
        public ?float $avgGameTime,
        public ?float $avgKnockoutTime,
    ) {
    }

    /**
     * Builds the stats from a result row of the query
     *
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            rule: TypeHelper::string($row['rule']),
            map: TypeHelper::string($row['map']),
            count: new KnockoutCount(
                TypeHelper::int($row['battles']),
                TypeHelper::int($row['knockouts']),
            ),
            avgGameTime: $row['avg_game_time'] === null ? null : TypeHelper::float($row['avg_game_time']),
            avgKnockoutTime: $row['avg_knockout_time'] === null
                ? null
                : TypeHelper::float($row['avg_knockout_time']),
        );
    }

    /**
     * Returns the average seconds of the battles, or null when it rounds to 0 or is unknown
     */
    public function avgGameSeconds(): ?int
    {
        $seconds = $this->avgGameTime === null ? 0 : (int)round($this->avgGameTime);
        return $seconds > 0 ? $seconds : null;
    }

    /**
     * Returns the average seconds to the knockouts, or null unless it is before the end of a battle
     */
    public function avgKnockoutSeconds(): ?int
    {
        $seconds = $this->avgKnockoutTime === null ? 0 : (int)round($this->avgKnockoutTime);
        return $seconds > 0 && $seconds < self::BATTLE_SECONDS ? $seconds : null;
    }
}
