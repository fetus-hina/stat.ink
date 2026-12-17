<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\WeaponType2JsonTrait;
use app\models\traits\WeaponType2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon_type2".
 *
 * @property int $id
 * @property string $key
 * @property int $category_id
 * @property string $name
 * @property int $rank
 *
 * @property WeaponCategory2 $category
 * @property StatWeapon2KdWinRate[] $statWeapon2KdWinRates
 * @property Weapon2[] $weapon2s
 */
final class WeaponType2 extends ActiveRecord
{
    use WeaponType2JsonTrait;
    use WeaponType2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'weapon_type2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'category_id', 'name', 'rank'], 'required'],
            [['category_id', 'rank'], 'default', 'value' => null],
            [['category_id', 'rank'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['category_id', 'rank'], 'unique', 'targetAttribute' => ['category_id', 'rank']],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => WeaponCategory2::class, 'targetAttribute' => ['category_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'category_id' => 'Category ID',
            'name' => 'Name',
            'rank' => 'Rank',
        ];
    }

    /**
     * @return ActiveQuery<WeaponCategory2>
     */
    public function getCategory(): ActiveQuery
    {
        return $this->hasOne(WeaponCategory2::class, ['id' => 'category_id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2KdWinRate>
     */
    public function getStatWeapon2KdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2KdWinRate::class, ['weapon_type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon2s(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['type_id' => 'id']);
    }
}
