<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_tricolor_player_gear_power3".
 *
 * @property int $id
 * @property int $player_id
 * @property int $ability_id
 * @property int $gear_power
 *
 * @property Ability3 $ability
 * @property BattleTricolorPlayer3 $player
 */
final class BattleTricolorPlayerGearPower3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_tricolor_player_gear_power3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['player_id', 'ability_id', 'gear_power'], 'required'],
            [['player_id', 'ability_id', 'gear_power'], 'default', 'value' => null],
            [['player_id', 'ability_id', 'gear_power'], 'integer'],
            [['player_id', 'ability_id'], 'unique', 'targetAttribute' => ['player_id', 'ability_id']],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability3::class, 'targetAttribute' => ['ability_id' => 'id']],
            [['player_id'], 'exist', 'skipOnError' => true, 'targetClass' => BattleTricolorPlayer3::class, 'targetAttribute' => ['player_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'player_id' => 'Player ID',
            'ability_id' => 'Ability ID',
            'gear_power' => 'Gear Power',
        ];
    }

    /**
     * @return ActiveQuery<Ability3>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability3::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayer3>
     */
    public function getPlayer(): ActiveQuery
    {
        return $this->hasOne(BattleTricolorPlayer3::class, ['id' => 'player_id']);
    }
}
