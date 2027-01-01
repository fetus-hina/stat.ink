<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\bosses;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The appearances and defeats of a boss Salmonid in the jobs of a user
 *
 * The property names are those the view reads as the attributes of the grid.
 */
final readonly class BossStats
{
    /**
     * @param int $defeated The defeats by the team
     * @param int $defeated_by_me The defeats by the user
     */
    public function __construct(
        public string $boss_key,
        public int $appearances,
        public int $defeated,
        public int $defeated_by_me,
    ) {
    }

    /**
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            boss_key: TypeHelper::string($row['boss_key']),
            appearances: TypeHelper::int($row['appearances']),
            defeated: TypeHelper::int($row['defeated']),
            defeated_by_me: TypeHelper::int($row['defeated_by_me']),
        );
    }

    /**
     * Returns the defeats by the team per appearance, or null without appearances
     */
    public function defeatRate(): int|float|null
    {
        return $this->appearances < 1 ? null : $this->defeated / $this->appearances;
    }

    /**
     * Returns the defeats by the user per appearance, or null without appearances
     */
    public function myDefeatRate(): int|float|null
    {
        return $this->appearances < 1 ? null : $this->defeated_by_me / $this->appearances;
    }

    /**
     * Returns the share of the user in the defeats by the team, or null without defeats
     */
    public function contribution(): int|float|null
    {
        return $this->defeated < 1 ? null : $this->defeated_by_me / $this->defeated;
    }
}
