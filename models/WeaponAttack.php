<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\WeaponAttackTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon_attack".
 *
 * @property int $id
 * @property int $main_weapon_id
 * @property int $version_id
 * @property-read numeric-string $damage
 * @property-write float|string $damage
 *
 * @property Weapon $mainWeapon
 * @property SplatoonVersion $version
 */
final class WeaponAttack extends ActiveRecord
{
    use WeaponAttackTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'weapon_attack';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['version_id'], 'default', 'value' => 1],
            [['main_weapon_id', 'damage'], 'required'],
            [['main_weapon_id', 'version_id'], 'default', 'value' => null],
            [['main_weapon_id', 'version_id'], 'integer'],
            [['damage'], 'number'],
            [['main_weapon_id', 'version_id'], 'unique', 'targetAttribute' => ['main_weapon_id', 'version_id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion::class, 'targetAttribute' => ['version_id' => 'id']],
            [['main_weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['main_weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'main_weapon_id' => 'Main Weapon ID',
            'version_id' => 'Version ID',
            'damage' => 'Damage',
        ];
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getMainWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'main_weapon_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'version_id']);
    }
}
