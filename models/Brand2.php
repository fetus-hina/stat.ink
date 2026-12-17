<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Brand2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "brand2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $strength_id
 * @property int|null $weakness_id
 *
 * @property Gear2[] $gear2s
 * @property Ability2|null $strength
 * @property Ability2|null $weakness
 */
final class Brand2 extends ActiveRecord
{
    use Brand2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'brand2';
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
            [['strength_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability2::class, 'targetAttribute' => ['strength_id' => 'id']],
            [['weakness_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability2::class, 'targetAttribute' => ['weakness_id' => 'id']],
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
     * @return ActiveQuery<Gear2>
     */
    public function getGear2s(): ActiveQuery
    {
        return $this->hasMany(Gear2::class, ['brand_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getStrength(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'strength_id']);
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getWeakness(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'weakness_id']);
    }
}
