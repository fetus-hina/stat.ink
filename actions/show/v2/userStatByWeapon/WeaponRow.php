<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatByWeapon;

use TypeError;
use ValueError;
use Yii;
use app\components\helpers\TypeHelper;

/**
 * The battles of a user with a weapon of Splatoon 2
 */
final readonly class WeaponRow
{
    /**
     * @param string $weapon_name The translated name
     * @param string $subweapon_name The translated name
     * @param string $special_name The translated name
     * @param float|null $win_rate The wins in the battles that have a result, or null without them
     */
    public function __construct(
        public int $weapon_id,
        public string $weapon_key,
        public string $weapon_name,
        public string $subweapon_key,
        public string $subweapon_name,
        public string $special_key,
        public string $special_name,
        public int $battles,
        public ?float $win_rate,
        public Distribution $kill,
        public Distribution $death,
        public Distribution $ka,
        public Distribution $sp,
    ) {
    }

    /**
     * Builds a row from a result row of the query, translating the names
     *
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            weapon_id: TypeHelper::int($row['weapon_id']),
            weapon_key: TypeHelper::string($row['weapon_key']),
            weapon_name: Yii::t('app-weapon2', TypeHelper::string($row['weapon_name'])),
            subweapon_key: TypeHelper::string($row['subweapon_key']),
            subweapon_name: Yii::t('app-subweapon2', TypeHelper::string($row['subweapon_name'])),
            special_key: TypeHelper::string($row['special_key']),
            special_name: Yii::t('app-special2', TypeHelper::string($row['special_name'])),
            battles: TypeHelper::int($row['battles']),
            win_rate: $row['win_rate'] === null ? null : TypeHelper::float($row['win_rate']),
            kill: Distribution::fromRow($row, 'kill'),
            death: Distribution::fromRow($row, 'death'),
            ka: Distribution::fromRow($row, 'ka'),
            sp: Distribution::fromRow($row, 'sp'),
        );
    }

    /**
     * Returns the distribution of "kill", "death", "ka" (kills or assists) or "sp" (specials)
     *
     * @throws ValueError
     */
    public function distribution(string $name): Distribution
    {
        return match ($name) {
            'kill' => $this->kill,
            'death' => $this->death,
            'ka' => $this->ka,
            'sp' => $this->sp,
            default => throw new ValueError("Unknown distribution: {$name}"),
        };
    }
}
