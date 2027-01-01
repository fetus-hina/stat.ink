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
 * The waves of a user with a weapon in a schedule, in the normal waves and in the extra wave
 */
final readonly class WeaponStats
{
    public function __construct(
        public int $weaponId,
        public int $normalWaves,
        public int $normalCleared,
        public int $xtraWaves,
        public int $xtraCleared,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            weaponId: TypeHelper::int($row['weapon_id'] ?? null),
            normalWaves: TypeHelper::int($row['normal_waves'] ?? null),
            normalCleared: TypeHelper::int($row['normal_cleared'] ?? null),
            xtraWaves: TypeHelper::int($row['xtra_waves'] ?? null),
            xtraCleared: TypeHelper::int($row['xtra_cleared'] ?? null),
        );
    }

    /**
     * Returns the waves with the weapon, normal and extra
     */
    public function totalWaves(): int
    {
        return $this->normalWaves + $this->xtraWaves;
    }

    /**
     * Returns the cleared normal waves per normal wave, or null without normal waves
     */
    public function normalClearRate(): ?float
    {
        return $this->normalWaves > 0 ? $this->normalCleared / $this->normalWaves : null;
    }

    /**
     * Returns the cleared extra waves per extra wave, or null without extra waves
     */
    public function xtraClearRate(): ?float
    {
        return $this->xtraWaves > 0 ? $this->xtraCleared / $this->xtraWaves : null;
    }
}
