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
 * This is the model class for table "subweapon3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $rank
 *
 * @property Subweapon3Alias[] $subweapon3Aliases
 * @property Weapon3[] $weapon3s
 */
final class Subweapon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'subweapon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'rank'], 'required'],
            [['rank'], 'default', 'value' => null],
            [['rank'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 48],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['rank'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'rank' => 'Rank',
        ];
    }

    /**
     * @return ActiveQuery<Subweapon3Alias>
     */
    public function getSubweapon3Aliases(): ActiveQuery
    {
        return $this->hasMany(Subweapon3Alias::class, ['subweapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon3s(): ActiveQuery
    {
        return $this->hasMany(Weapon3::class, ['subweapon_id' => 'id']);
    }
}
