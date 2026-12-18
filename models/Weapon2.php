<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Weapon2JsonTrait;
use app\models\traits\Weapon2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon2".
 *
 * @property int $id
 * @property string $key
 * @property int $type_id
 * @property int $subweapon_id
 * @property int $special_id
 * @property string $name
 * @property int $canonical_id
 * @property int $main_group_id
 * @property int|null $splatnet
 * @property int $main_power_up_id
 *
 * @property Battle2[] $battle2s
 * @property BattlePlayer2[] $battlePlayer2s
 * @property Weapon2 $canonical
 * @property DeathReason2[] $deathReason2s
 * @property Weapon2 $mainGroup
 * @property MainPowerUp2 $mainPowerUp
 * @property SalmonMainWeapon2[] $salmonMainWeapon2s
 * @property SalmonWeapon2[] $salmonWeapon2s
 * @property Special2 $special
 * @property SalmonMap2[] $stages
 * @property StatSalmon2WeaponClearRate[] $statSalmon2WeaponClearRates
 * @property StatWeapon2Result[] $statWeapon2Results
 * @property StatWeapon2Tier[] $statWeapon2Tiers
 * @property StatWeapon2UseCountPerMonth[] $statWeapon2UseCountPerMonths
 * @property StatWeapon2UseCountPerWeek[] $statWeapon2UseCountPerWeeks
 * @property StatWeapon2UseCount[] $statWeapon2UseCounts
 * @property Subweapon2 $subweapon
 * @property WeaponType2 $type
 * @property UserWeapon2[] $userWeapon2s
 * @property User[] $users
 * @property SplatoonVersion2[] $versions
 * @property Weapon2[] $weapon2s
 * @property Weapon2[] $weapon2s0
 * @property WeaponAttack2[] $weaponAttack2s
 */
final class Weapon2 extends ActiveRecord
{
    use Weapon2JsonTrait;
    use Weapon2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'weapon2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet'], 'default', 'value' => null],
            [['key', 'type_id', 'subweapon_id', 'special_id', 'name', 'canonical_id', 'main_group_id', 'main_power_up_id'], 'required'],
            [['type_id', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id', 'splatnet', 'main_power_up_id'], 'default', 'value' => null],
            [['type_id', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id', 'splatnet', 'main_power_up_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['splatnet'], 'unique'],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['main_power_up_id'], 'exist', 'skipOnError' => true, 'targetClass' => MainPowerUp2::class, 'targetAttribute' => ['main_power_up_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special2::class, 'targetAttribute' => ['special_id' => 'id']],
            [['subweapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subweapon2::class, 'targetAttribute' => ['subweapon_id' => 'id']],
            [['canonical_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['canonical_id' => 'id']],
            [['main_group_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['main_group_id' => 'id']],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => WeaponType2::class, 'targetAttribute' => ['type_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'type_id' => 'Type ID',
            'subweapon_id' => 'Subweapon ID',
            'special_id' => 'Special ID',
            'name' => 'Name',
            'canonical_id' => 'Canonical ID',
            'main_group_id' => 'Main Group ID',
            'splatnet' => 'Splatnet',
            'main_power_up_id' => 'Main Power Up ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayer2s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getCanonical(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'canonical_id']);
    }

    /**
     * @return ActiveQuery<DeathReason2>
     */
    public function getDeathReason2s(): ActiveQuery
    {
        return $this->hasMany(DeathReason2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getMainGroup(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'main_group_id']);
    }

    /**
     * @return ActiveQuery<MainPowerUp2>
     */
    public function getMainPowerUp(): ActiveQuery
    {
        return $this->hasOne(MainPowerUp2::class, ['id' => 'main_power_up_id']);
    }

    /**
     * @return ActiveQuery<SalmonMainWeapon2>
     */
    public function getSalmonMainWeapon2s(): ActiveQuery
    {
        return $this->hasMany(SalmonMainWeapon2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWeapon2>
     */
    public function getSalmonWeapon2s(): ActiveQuery
    {
        return $this->hasMany(SalmonWeapon2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special2>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special2::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<SalmonMap2>
     */
    public function getStages(): ActiveQuery
    {
        return $this->hasMany(SalmonMap2::class, ['id' => 'stage_id'])->viaTable('stat_salmon2_weapon_clear_rate', ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon2WeaponClearRate>
     */
    public function getStatSalmon2WeaponClearRates(): ActiveQuery
    {
        return $this->hasMany(StatSalmon2WeaponClearRate::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Tier>
     */
    public function getStatWeapon2Tiers(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Tier::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCountPerMonth>
     */
    public function getStatWeapon2UseCountPerMonths(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCountPerMonth::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCountPerWeek>
     */
    public function getStatWeapon2UseCountPerWeeks(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCountPerWeek::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCount>
     */
    public function getStatWeapon2UseCounts(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCount::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Subweapon2>
     */
    public function getSubweapon(): ActiveQuery
    {
        return $this->hasOne(Subweapon2::class, ['id' => 'subweapon_id']);
    }

    /**
     * @return ActiveQuery<WeaponType2>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(WeaponType2::class, ['id' => 'type_id']);
    }

    /**
     * @return ActiveQuery<UserWeapon2>
     */
    public function getUserWeapon2s(): ActiveQuery
    {
        return $this->hasMany(UserWeapon2::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_weapon2', ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getVersions(): ActiveQuery
    {
        return $this->hasMany(SplatoonVersion2::class, ['id' => 'version_id'])->viaTable('weapon_attack2', ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getWeapon2s(): ActiveQuery
    {
        return $this->hasMany(self::class, ['canonical_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getWeapon2s0(): ActiveQuery
    {
        return $this->hasMany(self::class, ['main_group_id' => 'id']);
    }

    /**
     * @return ActiveQuery<WeaponAttack2>
     */
    public function getWeaponAttack2s(): ActiveQuery
    {
        return $this->hasMany(WeaponAttack2::class, ['weapon_id' => 'id']);
    }
}
