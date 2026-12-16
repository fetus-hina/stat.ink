<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_weapon".
 *
 * @property int $rule_id
 * @property int $weapon_id
 * @property int $players
 * @property int $total_kill
 * @property int $total_death
 * @property int $win_count
 * @property int|null $total_point
 * @property int|null $point_available
 *
 * @property Rule $rule
 * @property Weapon $weapon
 */
final class StatWeapon extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['total_point', 'point_available'], 'default', 'value' => null],
            [['rule_id', 'weapon_id', 'players', 'total_kill', 'total_death', 'win_count'], 'required'],
            [['rule_id', 'weapon_id', 'players', 'total_kill', 'total_death', 'win_count', 'total_point', 'point_available'], 'default', 'value' => null],
            [['rule_id', 'weapon_id', 'players', 'total_kill', 'total_death', 'win_count', 'total_point', 'point_available'], 'integer'],
            [['rule_id', 'weapon_id'], 'unique', 'targetAttribute' => ['rule_id', 'weapon_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'rule_id' => 'Rule ID',
            'weapon_id' => 'Weapon ID',
            'players' => 'Players',
            'total_kill' => 'Total Kill',
            'total_death' => 'Total Death',
            'win_count' => 'Win Count',
            'total_point' => 'Total Point',
            'point_available' => 'Point Available',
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
