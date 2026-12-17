<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "mainweapon3".
 *
 * @property int $id
 * @property string $key
 * @property int $type_id
 * @property string $name
 * @property-read numeric-string|null $matching_range
 * @property-write float|string|null $matching_range
 *
 * @property WeaponType3 $type
 * @property Weapon3[] $weapon3s
 */
final class Mainweapon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'mainweapon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['matching_range'], 'default', 'value' => null],
            [['key', 'type_id', 'name'], 'required'],
            [['type_id'], 'default', 'value' => null],
            [['type_id'], 'integer'],
            [['matching_range'], 'number'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 48],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => WeaponType3::class, 'targetAttribute' => ['type_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'type_id' => 'Type ID',
            'name' => 'Name',
            'matching_range' => 'Matching Range',
        ];
    }

    /**
     * @return ActiveQuery<WeaponType3>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(WeaponType3::class, ['id' => 'type_id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon3s(): ActiveQuery
    {
        return $this->hasMany(Weapon3::class, ['mainweapon_id' => 'id']);
    }
}
