<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function array_filter;
use function array_shift;
use function ceil;
use function min;
use function usort;
use function version_compare;

/**
 * This is the model class for table "weapon_attack".
 *
 * @property int $id
 * @property int $main_weapon_id
 * @property int $version_id
 * @property numeric-string $damage
 *
 * @property SplatoonVersion $version
 * @property Weapon $mainWeapon
 */
final class WeaponAttack extends ActiveRecord
{
    public static function findByWeaponAndVersion(Weapon $weapon, SplatoonVersion $version): ?static
    {
        // 当該ブキのデータを全部取り寄せる(どうせ大した量ではない)
        $list = static::find()
            ->with('version')
            ->andWhere(['{{weapon_attack}}.[[main_weapon_id]]' => $weapon->main_group_id])
            ->all();

        // 指定バージョンより先のバージョンは捨てる
        $list = array_filter($list, static fn ($target): bool => version_compare($target->version->tag, $version->tag, '<='));

        // 新しい順に並び替える
        usort($list, static fn ($a, $b): int => version_compare($b->version->tag, $a->version->tag));

        // 最初の要素が目的の代物
        return $list !== [] ? array_shift($list) : null;
    }

    #[Override]
    public static function tableName(): string
    {
        return 'weapon_attack';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['main_weapon_id', 'damage'], 'required'],
            [['main_weapon_id', 'version_id'], 'integer'],
            [['damage'], 'number'],
            [['main_weapon_id', 'version_id'], 'unique',
                'targetAttribute' => ['main_weapon_id', 'version_id'],
                'message' => 'The combination of Main Weapon ID and Version ID has already been taken.',
            ],
            [['version_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersion::class,
                'targetAttribute' => ['version_id' => 'id'],
            ],
            [['main_weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon::class,
                'targetAttribute' => ['main_weapon_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'main_weapon_id' => 'Main Weapon ID',
            'version_id' => 'Version ID',
            'damage' => 'Damage',
        ];
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getMainWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'main_weapon_id']);
    }

    public function getHitToKill(): float
    {
        return ceil(100 / $this->damage);
    }

    public function getDamageCap(): ?float
    {
        return match ($this->getHitToKill()) {
            1.0 => 999.9,
            2.0 => 99.9,
            3.0 => 49.9,
            4.0 => 33.3,
            5.0 => 24.9,
            default => null,
        };
    }

    public function getVirtualDamage(float|int $ratio): float|int
    {
        return $this->damage * $ratio;
    }

    public function getRealDamage(float|int $ratio): float|int
    {
        $virtual = $this->getVirtualDamage($ratio);
        $limit = 100 / $this->getHitToKill();
        return min($virtual, $limit);
    }
}
