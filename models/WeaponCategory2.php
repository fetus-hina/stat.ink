<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\WeaponCategory2JsonTrait;
use app\models\traits\WeaponCategory2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon_category2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property WeaponType2[] $weaponType2s
 */
final class WeaponCategory2 extends ActiveRecord
{
    use WeaponCategory2JsonTrait;
    use WeaponCategory2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'weapon_category2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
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
     * @return ActiveQuery<WeaponType2>
     */
    public function getWeaponType2s(): ActiveQuery
    {
        return $this->hasMany(WeaponType2::class, ['category_id' => 'id']);
    }
}
