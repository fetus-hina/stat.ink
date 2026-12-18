<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\WeaponTypeJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon_type".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Weapon[] $weapons
 */
final class WeaponType extends ActiveRecord
{
    use WeaponTypeJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'weapon_type';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key', 'name'], 'string', 'max' => 16],
            [['key'], 'unique'],
            [['name'], 'unique'],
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
     * @return ActiveQuery<Weapon>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon::class, ['type_id' => 'id']);
    }
}
