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
 * This is the model class for table "weapon3_alias".
 *
 * @property int $id
 * @property int $weapon_id
 * @property string $key
 *
 * @property Weapon3 $weapon
 */
final class Weapon3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'weapon3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon_id', 'key'], 'required'],
            [['weapon_id'], 'default', 'value' => null],
            [['weapon_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['weapon_id', 'key'], 'unique', 'targetAttribute' => ['weapon_id', 'key']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'weapon_id' => 'Weapon ID',
            'key' => 'Key',
        ];
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon3::class, ['id' => 'weapon_id']);
    }
}
