<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GearConfiguration2JsonTrait;
use app\models\traits\GearConfiguration2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear_configuration2".
 *
 * @property int $id
 * @property string $finger_print
 * @property int|null $gear_id
 * @property int|null $primary_ability_id
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 * @property Battle2[] $battle2s1
 * @property Gear2|null $gear
 * @property GearConfigurationSecondary2[] $gearConfigurationSecondary2s
 * @property Ability2|null $primaryAbility
 */
final class GearConfiguration2 extends ActiveRecord
{
    use GearConfiguration2JsonTrait;
    use GearConfiguration2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration2';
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
            [['primary_ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability2::class, 'targetAttribute' => ['primary_ability_id' => 'id']],
            [['gear_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gear2::class, 'targetAttribute' => ['gear_id' => 'id']],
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['headgear_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['clothing_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s1(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['shoes_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear2>
     */
    public function getGear(): ActiveQuery
    {
        return $this->hasOne(Gear2::class, ['id' => 'gear_id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary2>
     */
    public function getGearConfigurationSecondary2s(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary2::class, ['config_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getPrimaryAbility(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'primary_ability_id']);
    }
}
