<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GearTypeJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear_type".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Ability3[] $ability3s
 * @property Gear2[] $gear2s
 * @property Gear[] $gears
 */
final class GearType extends ActiveRecord
{
    use GearTypeJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear_type';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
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
     * @return ActiveQuery<Ability3>
     */
    public function getAbility3s(): ActiveQuery
    {
        return $this->hasMany(Ability3::class, ['gear_type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear2>
     */
    public function getGear2s(): ActiveQuery
    {
        return $this->hasMany(Gear2::class, ['type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear>
     */
    public function getGears(): ActiveQuery
    {
        return $this->hasMany(Gear::class, ['type_id' => 'id']);
    }
}
