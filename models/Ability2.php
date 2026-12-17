<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Ability2JsonTrait;
use app\models\traits\Ability2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ability2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $splatnet
 * @property bool $primary_only
 *
 * @property Brand2[] $brand2s
 * @property Brand2[] $brand2s0
 * @property Gear2[] $gear2s
 * @property GearConfiguration2[] $gearConfiguration2s
 * @property GearConfigurationSecondary2[] $gearConfigurationSecondary2s
 */
final class Ability2 extends ActiveRecord
{
    use Ability2JsonTrait;
    use Ability2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'ability2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet'], 'default', 'value' => null],
            [['primary_only'], 'default', 'value' => 0],
            [['key', 'name'], 'required'],
            [['splatnet'], 'default', 'value' => null],
            [['splatnet'], 'integer'],
            [['primary_only'], 'boolean'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['splatnet'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'splatnet' => 'Splatnet',
            'primary_only' => 'Primary Only',
        ];
    }

    /**
     * @return ActiveQuery<Brand2>
     */
    public function getBrand2s(): ActiveQuery
    {
        return $this->hasMany(Brand2::class, ['strength_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Brand2>
     */
    public function getBrand2s0(): ActiveQuery
    {
        return $this->hasMany(Brand2::class, ['weakness_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear2>
     */
    public function getGear2s(): ActiveQuery
    {
        return $this->hasMany(Gear2::class, ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getGearConfiguration2s(): ActiveQuery
    {
        return $this->hasMany(GearConfiguration2::class, ['primary_ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary2>
     */
    public function getGearConfigurationSecondary2s(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary2::class, ['ability_id' => 'id']);
    }
}
