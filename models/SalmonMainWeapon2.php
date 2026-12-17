<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\SalmonMainWeapon2Query;
use app\models\traits\SalmonMainWeapon2JsonTrait;
use app\models\traits\SalmonMainWeapon2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_main_weapon2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $splatnet
 * @property int|null $weapon_id
 *
 * @property SalmonPlayerWeapon2[] $salmonPlayerWeapon2s
 * @property Weapon2|null $weapon
 */
final class SalmonMainWeapon2 extends ActiveRecord
{
    use SalmonMainWeapon2JsonTrait;
    use SalmonMainWeapon2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_main_weapon2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet', 'weapon_id'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['splatnet', 'weapon_id'], 'default', 'value' => null],
            [['splatnet', 'weapon_id'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'splatnet' => 'Splatnet',
            'weapon_id' => 'Weapon ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonPlayerWeapon2>
     */
    public function getSalmonPlayerWeapon2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerWeapon2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    #[Override]
    public static function find(): SalmonMainWeapon2Query
    {
        return new SalmonMainWeapon2Query(self::class);
    }
}
