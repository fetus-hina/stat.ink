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

/**
 * This is the model class for table "stat_weapon_use_count_per_week".
 *
 * @property int $isoyear
 * @property int $isoweek
 * @property int $rule_id
 * @property int $weapon_id
 * @property int $battles
 * @property int $wins
 *
 * @property Rule $rule
 * @property Weapon $weapon
 */
final class StatWeaponUseCountPerWeek extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon_use_count_per_week';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['isoyear', 'isoweek', 'rule_id', 'weapon_id', 'battles', 'wins'], 'required'],
            [['isoyear', 'isoweek', 'rule_id', 'weapon_id', 'battles', 'wins'], 'default', 'value' => null],
            [['isoyear', 'isoweek', 'rule_id', 'weapon_id', 'battles', 'wins'], 'integer'],
            [['isoyear', 'isoweek', 'rule_id', 'weapon_id'], 'unique', 'targetAttribute' => ['isoyear', 'isoweek', 'rule_id', 'weapon_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'isoyear' => 'Isoyear',
            'isoweek' => 'Isoweek',
            'rule_id' => 'Rule ID',
            'weapon_id' => 'Weapon ID',
            'battles' => 'Battles',
            'wins' => 'Wins',
        ];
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
