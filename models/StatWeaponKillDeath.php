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
 * This is the model class for table "stat_weapon_kill_death".
 *
 * @property int $weapon_id
 * @property int $rule_id
 * @property int $kill
 * @property int $death
 * @property int $battle
 * @property int $win
 *
 * @property Rule $rule
 * @property Weapon $weapon
 */
final class StatWeaponKillDeath extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon_kill_death';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon_id', 'rule_id', 'kill', 'death', 'battle', 'win'], 'required'],
            [['weapon_id', 'rule_id', 'kill', 'death', 'battle', 'win'], 'default', 'value' => null],
            [['weapon_id', 'rule_id', 'kill', 'death', 'battle', 'win'], 'integer'],
            [['weapon_id', 'rule_id', 'kill', 'death'], 'unique', 'targetAttribute' => ['weapon_id', 'rule_id', 'kill', 'death']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'weapon_id' => 'Weapon ID',
            'rule_id' => 'Rule ID',
            'kill' => 'Kill',
            'death' => 'Death',
            'battle' => 'Battle',
            'win' => 'Win',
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
