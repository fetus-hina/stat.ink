<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon_attack2".
 *
 * @property int $weapon_id
 * @property int $version_id
 * @property-read numeric-string $damage
 * @property-write float|string $damage
 * @property-read numeric-string|null $damage2
 * @property-write float|string|null $damage2
 * @property-read numeric-string|null $damage3
 * @property-write float|string|null $damage3
 *
 * @property SplatoonVersion2 $version
 * @property Weapon2 $weapon
 */
final class WeaponAttack2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'weapon_attack2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['damage2', 'damage3'], 'default', 'value' => null],
            [['weapon_id', 'version_id', 'damage'], 'required'],
            [['weapon_id', 'version_id'], 'default', 'value' => null],
            [['weapon_id', 'version_id'], 'integer'],
            [['damage', 'damage2', 'damage3'], 'number'],
            [['weapon_id', 'version_id'], 'unique', 'targetAttribute' => ['weapon_id', 'version_id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion2::class, 'targetAttribute' => ['version_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'weapon_id' => 'Weapon ID',
            'version_id' => 'Version ID',
            'damage' => 'Damage',
            'damage2' => 'Damage2',
            'damage3' => 'Damage3',
        ];
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion2::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }
}
