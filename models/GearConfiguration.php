<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GearConfigurationJsonTrait;
use app\models\traits\GearConfigurationTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear_configuration".
 *
 * @property int $id
 * @property string $finger_print
 * @property int|null $gear_id
 * @property int|null $primary_ability_id
 *
 * @property Battle[] $battles
 * @property Battle[] $battles0
 * @property Battle[] $battles1
 * @property Gear|null $gear
 * @property GearConfigurationSecondary[] $gearConfigurationSecondaries
 * @property Ability|null $primaryAbility
 */
final class GearConfiguration extends ActiveRecord
{
    use GearConfigurationJsonTrait;
    use GearConfigurationTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['gear_id', 'primary_ability_id'], 'default', 'value' => null],
            [['finger_print'], 'required'],
            [['gear_id', 'primary_ability_id'], 'default', 'value' => null],
            [['gear_id', 'primary_ability_id'], 'integer'],
            [['finger_print'], 'string', 'max' => 43],
            [['finger_print'], 'unique'],
            [['primary_ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability::class, 'targetAttribute' => ['primary_ability_id' => 'id']],
            [['gear_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gear::class, 'targetAttribute' => ['gear_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'finger_print' => 'Finger Print',
            'gear_id' => 'Gear ID',
            'primary_ability_id' => 'Primary Ability ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['headgear_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles0(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['clothing_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles1(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['shoes_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear>
     */
    public function getGear(): ActiveQuery
    {
        return $this->hasOne(Gear::class, ['id' => 'gear_id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary>
     */
    public function getGearConfigurationSecondaries(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary::class, ['config_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getPrimaryAbility(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'primary_ability_id']);
    }
}
