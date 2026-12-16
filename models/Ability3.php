<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ability3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $rank
 * @property bool $primary_only
 * @property string $sendouink
 * @property int|null $gear_type_id
 *
 * @property BattlePlayerGearPower3[] $battlePlayerGearPower3s
 * @property BattleTricolorPlayerGearPower3[] $battleTricolorPlayerGearPower3s
 * @property GearConfiguration3[] $gearConfiguration3s
 * @property GearConfigurationSecondary3[] $gearConfigurationSecondary3s
 * @property GearType|null $gearType
 * @property BattlePlayer3[] $players
 * @property BattleTricolorPlayer3[] $players0
 */
final class Ability3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'ability3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['gear_type_id'], 'default', 'value' => null],
            [['key', 'name', 'rank', 'primary_only', 'sendouink'], 'required'],
            [['rank', 'gear_type_id'], 'default', 'value' => null],
            [['rank', 'gear_type_id'], 'integer'],
            [['primary_only'], 'boolean'],
            [['key', 'name'], 'string', 'max' => 32],
            [['sendouink'], 'string', 'max' => 3],
            [['key'], 'unique'],
            [['rank'], 'unique'],
            [['sendouink'], 'unique'],
            [['gear_type_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearType::class, 'targetAttribute' => ['gear_type_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'rank' => 'Rank',
            'primary_only' => 'Primary Only',
            'sendouink' => 'Sendouink',
            'gear_type_id' => 'Gear Type ID',
        ];
    }

    /**
     * @return ActiveQuery<BattlePlayerGearPower3>
     */
    public function getBattlePlayerGearPower3s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayerGearPower3::class, ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayerGearPower3>
     */
    public function getBattleTricolorPlayerGearPower3s(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayerGearPower3::class, ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration3>
     */
    public function getGearConfiguration3s(): ActiveQuery
    {
        return $this->hasMany(GearConfiguration3::class, ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary3>
     */
    public function getGearConfigurationSecondary3s(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary3::class, ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearType>
     */
    public function getGearType(): ActiveQuery
    {
        return $this->hasOne(GearType::class, ['id' => 'gear_type_id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer3>
     */
    public function getPlayers(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer3::class, ['id' => 'player_id'])->viaTable('battle_player_gear_power3', ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayer3>
     */
    public function getPlayers0(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayer3::class, ['id' => 'player_id'])->viaTable('battle_tricolor_player_gear_power3', ['ability_id' => 'id']);
    }
}
