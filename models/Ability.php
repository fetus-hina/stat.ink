<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\AbilityJsonTrait;
use app\models\traits\AbilityTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ability".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Brand[] $brands
 * @property Brand[] $brands0
 * @property GearConfigurationSecondary[] $gearConfigurationSecondaries
 * @property GearConfiguration[] $gearConfigurations
 * @property Gear[] $gears
 */
final class Ability extends ActiveRecord
{
    use AbilityJsonTrait;
    use AbilityTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'ability';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Brand>
     */
    public function getBrands(): ActiveQuery
    {
        return $this->hasMany(Brand::class, ['strength_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Brand>
     */
    public function getBrands0(): ActiveQuery
    {
        return $this->hasMany(Brand::class, ['weakness_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary>
     */
    public function getGearConfigurationSecondaries(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary::class, ['ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getGearConfigurations(): ActiveQuery
    {
        return $this->hasMany(GearConfiguration::class, ['primary_ability_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear>
     */
    public function getGears(): ActiveQuery
    {
        return $this->hasMany(Gear::class, ['ability_id' => 'id']);
    }
}
