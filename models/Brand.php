<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BrandJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "brand".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $strength_id
 * @property int|null $weakness_id
 *
 * @property Gear[] $gears
 * @property Ability|null $strength
 * @property Ability|null $weakness
 */
final class Brand extends ActiveRecord
{
    use BrandJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'brand';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['strength_id', 'weakness_id'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['strength_id', 'weakness_id'], 'default', 'value' => null],
            [['strength_id', 'weakness_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['strength_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability::class, 'targetAttribute' => ['strength_id' => 'id']],
            [['weakness_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability::class, 'targetAttribute' => ['weakness_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'strength_id' => 'Strength ID',
            'weakness_id' => 'Weakness ID',
        ];
    }

    /**
     * @return ActiveQuery<Gear>
     */
    public function getGears(): ActiveQuery
    {
        return $this->hasMany(Gear::class, ['brand_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getStrength(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'strength_id']);
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getWeakness(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'weakness_id']);
    }
}
