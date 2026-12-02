<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatByWeapon;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The battles with a weapon
 *
 * The rates are int when the division is exact, as the sort values of the view are their string
 * representations.
 */
final readonly class WeaponRow
{
    /**
     * @param string $weapon_name The untranslated name
     * @param int $kills The kills of the battles that have both the kills and the deaths
     * @param int $deaths The deaths of the battles that have both the kills and the deaths
     * @param int $kd_available The number of the battles that have both the kills and the deaths
     */
    public function __construct(
        public string $weapon_key,
        public string $weapon_name,
        public int $battles,
        public int $battles_win,
        public int $kills,
        public int $deaths,
        public int $kd_available,
    ) {
    }

    /**
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            weapon_key: TypeHelper::string($row['weapon_key']),
            weapon_name: TypeHelper::string($row['weapon_name']),
            battles: TypeHelper::int($row['battles']),
            battles_win: TypeHelper::int($row['battles_win']),
            kills: TypeHelper::int($row['kills']),
            deaths: TypeHelper::int($row['deaths']),
            kd_available: TypeHelper::int($row['kd_available']),
        );
    }

    public function winRate(): int|float
    {
        return $this->battles_win / $this->battles;
    }

    public function killsPerBattle(): int|float|null
    {
        return $this->kd_available < 1 ? null : $this->kills / $this->kd_available;
    }

    public function deathsPerBattle(): int|float|null
    {
        return $this->kd_available < 1 ? null : $this->deaths / $this->kd_available;
    }

    /**
     * Returns the kill ratio, 99.999 for kills without deaths, or 0.0 without kills and deaths
     */
    public function killRatio(): int|float|null
    {
        if ($this->kd_available < 1) {
            return null;
        }

        if ($this->deaths === 0) {
            return $this->kills === 0 ? 0.0 : 99.999;
        }

        return $this->kills / $this->deaths;
    }
}
