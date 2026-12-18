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
 * This is the model class for table "gear_configuration3".
 *
 * @property int $id
 * @property string $fingerprint
 * @property int|null $ability_id
 *
 * @property Ability3|null $ability
 * @property BattlePlayer3[] $battlePlayer3s
 * @property BattlePlayer3[] $battlePlayer3s0
 * @property BattlePlayer3[] $battlePlayer3s1
 * @property BattleTricolorPlayer3[] $battleTricolorPlayer3s
 * @property BattleTricolorPlayer3[] $battleTricolorPlayer3s0
 * @property BattleTricolorPlayer3[] $battleTricolorPlayer3s1
 * @property GearConfigurationSecondary3[] $gearConfigurationSecondary3s
 */
final class GearConfiguration3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['ability_id'], 'default', 'value' => null],
            [['fingerprint'], 'required'],
            [['fingerprint'], 'string'],
            [['ability_id'], 'default', 'value' => null],
            [['ability_id'], 'integer'],
            [['fingerprint'], 'unique'],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability3::class, 'targetAttribute' => ['ability_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'fingerprint' => 'Fingerprint',
            'ability_id' => 'Ability ID',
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
     * @return ActiveQuery<BattlePlayer3>
     */
    public function getBattlePlayer3s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer3::class, ['headgear_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer3>
     */
    public function getBattlePlayer3s0(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer3::class, ['clothing_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer3>
     */
    public function getBattlePlayer3s1(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer3::class, ['shoes_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayer3>
     */
    public function getBattleTricolorPlayer3s(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayer3::class, ['headgear_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayer3>
     */
    public function getBattleTricolorPlayer3s0(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayer3::class, ['clothing_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayer3>
     */
    public function getBattleTricolorPlayer3s1(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayer3::class, ['shoes_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary3>
     */
    public function getGearConfigurationSecondary3s(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary3::class, ['config_id' => 'id']);
    }
}
