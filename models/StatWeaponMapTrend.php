<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\StatWeaponMapTrendJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_weapon_map_trend".
 *
 * @property int $rule_id
 * @property int $map_id
 * @property int $weapon_id
 * @property int $battles
 *
 * @property Map $map
 * @property Rule $rule
 * @property Weapon $weapon
 */
final class StatWeaponMapTrend extends ActiveRecord
{
    use StatWeaponMapTrendJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon_map_trend';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rule_id', 'map_id', 'weapon_id', 'battles'], 'required'],
            [['rule_id', 'map_id', 'weapon_id', 'battles'], 'default', 'value' => null],
            [['rule_id', 'map_id', 'weapon_id', 'battles'], 'integer'],
            [['rule_id', 'map_id', 'weapon_id'], 'unique', 'targetAttribute' => ['rule_id', 'map_id', 'weapon_id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map::class, 'targetAttribute' => ['map_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'rule_id' => 'Rule ID',
            'map_id' => 'Map ID',
            'weapon_id' => 'Weapon ID',
            'battles' => 'Battles',
        ];
    }

    /**
     * @return ActiveQuery<Map>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map::class, ['id' => 'map_id']);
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
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id']);
    }
}
