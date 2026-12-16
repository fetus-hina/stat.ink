<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\StatWeaponVsWeaponQuery;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_weapon_vs_weapon".
 *
 * @property int $version_id
 * @property int $rule_id
 * @property int $weapon_id_1
 * @property int $weapon_id_2
 * @property int $battle_count
 * @property int $win_count
 *
 * @property SplatoonVersion $version
 * @property Rule $rule
 * @property Weapon $weaponId1
 * @property Weapon $weaponId2
 */
final class StatWeaponVsWeapon extends ActiveRecord
{
    #[Override]
    public static function find(): StatWeaponVsWeaponQuery
    {
        return new StatWeaponVsWeaponQuery(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon_vs_weapon';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['version_id', 'rule_id', 'weapon_id_1', 'weapon_id_2', 'battle_count', 'win_count'], 'required'],
            [['version_id', 'rule_id', 'weapon_id_1', 'weapon_id_2', 'battle_count', 'win_count'], 'integer'],
            [['version_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersion::class,
                'targetAttribute' => ['version_id' => 'id'],
            ],
            [['rule_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rule::class,
                'targetAttribute' => ['version_id' => 'id'],
            ],
            [['weapon_id_1'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon::class,
                'targetAttribute' => ['weapon_id_1' => 'id'],
            ],
            [['weapon_id_2'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon::class,
                'targetAttribute' => ['weapon_id_2' => 'id'],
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
            'version_id' => 'Version ID',
            'rule_id' => 'Rule ID',
            'weapon_id_1' => 'Weapon Id 1',
            'weapon_id_2' => 'Weapon Id 2',
            'battle_count' => 'Battle Count',
            'win_count' => 'Win Count',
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
     * @return ActiveQuery<Rule>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeaponId1(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id_1']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeaponId2(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id_2']);
    }
}
