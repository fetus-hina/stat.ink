<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Gear2JsonTrait;
use app\models\traits\Gear2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear2".
 *
 * @property int $id
 * @property string $key
 * @property int $type_id
 * @property int $brand_id
 * @property string $name
 * @property int|null $ability_id
 * @property int|null $splatnet
 *
 * @property Ability2|null $ability
 * @property Brand2 $brand
 * @property GearConfiguration2[] $gearConfiguration2s
 * @property GearType $type
 */
final class Gear2 extends ActiveRecord
{
    use Gear2JsonTrait;
    use Gear2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['ability_id', 'splatnet'], 'default', 'value' => null],
            [['key', 'type_id', 'brand_id', 'name'], 'required'],
            [['type_id', 'brand_id', 'ability_id', 'splatnet'], 'default', 'value' => null],
            [['type_id', 'brand_id', 'ability_id', 'splatnet'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['type_id', 'splatnet'], 'unique', 'targetAttribute' => ['type_id', 'splatnet']],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability2::class, 'targetAttribute' => ['ability_id' => 'id']],
            [['brand_id'], 'exist', 'skipOnError' => true, 'targetClass' => Brand2::class, 'targetAttribute' => ['brand_id' => 'id']],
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
            'splatnet' => 'Splatnet',
        ];
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<Brand2>
     */
    public function getBrand(): ActiveQuery
    {
        return $this->hasOne(Brand2::class, ['id' => 'brand_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getGearConfiguration2s(): ActiveQuery
    {
        return $this->hasMany(GearConfiguration2::class, ['gear_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(GearType::class, ['id' => 'type_id']);
    }
}
