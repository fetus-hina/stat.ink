<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GearJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear".
 *
 * @property int $id
 * @property string $key
 * @property int $type_id
 * @property int $brand_id
 * @property string $name
 * @property int $ability_id
 *
 * @property Ability $ability
 * @property Brand $brand
 * @property GearConfiguration[] $gearConfigurations
 * @property GearType $type
 */
final class Gear extends ActiveRecord
{
    use GearJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'type_id', 'brand_id', 'name', 'ability_id'], 'required'],
            [['type_id', 'brand_id', 'ability_id'], 'default', 'value' => null],
            [['type_id', 'brand_id', 'ability_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability::class, 'targetAttribute' => ['ability_id' => 'id']],
            [['brand_id'], 'exist', 'skipOnError' => true, 'targetClass' => Brand::class, 'targetAttribute' => ['brand_id' => 'id']],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearType::class, 'targetAttribute' => ['type_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'type_id' => 'Type ID',
            'brand_id' => 'Brand ID',
            'name' => 'Name',
            'ability_id' => 'Ability ID',
        ];
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<Brand>
     */
    public function getBrand(): ActiveQuery
    {
        return $this->hasOne(Brand::class, ['id' => 'brand_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getGearConfigurations(): ActiveQuery
    {
        return $this->hasMany(GearConfiguration::class, ['gear_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(GearType::class, ['id' => 'type_id']);
    }
}
