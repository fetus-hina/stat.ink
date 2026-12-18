<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\WeaponQuery;
use app\models\traits\WeaponJsonTrait;
use app\models\traits\WeaponTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "weapon".
 *
 * @property int $id
 * @property int $type_id
 * @property string $key
 * @property string $name
 * @property int $subweapon_id
 * @property int $special_id
 * @property int $canonical_id
 * @property int $main_group_id
 *
 * @property BattlePlayer[] $battlePlayers
 * @property Battle[] $battles
 * @property Weapon $canonical
 * @property DeathReason[] $deathReasons
 * @property Weapon $mainGroup
 * @property Rule[] $rules
 * @property Special $special
 * @property StatWeaponKdWinRate[] $statWeaponKdWinRates
 * @property StatWeaponKillDeath[] $statWeaponKillDeaths
 * @property StatWeaponMapTrend[] $statWeaponMapTrends
 * @property StatWeaponUseCountPerWeek[] $statWeaponUseCountPerWeeks
 * @property StatWeaponUseCount[] $statWeaponUseCounts
 * @property StatWeaponVsWeapon[] $statWeaponVsWeapons
 * @property StatWeaponVsWeapon[] $statWeaponVsWeapons0
 * @property StatWeapon[] $statWeapons
 * @property Subweapon $subweapon
 * @property WeaponType $type
 * @property UserWeapon[] $userWeapons
 * @property User[] $users
 * @property SplatoonVersion[] $versions
 * @property WeaponAttack[] $weaponAttacks
 * @property Weapon[] $weapons
 * @property Weapon[] $weapons0
 */
final class Weapon extends ActiveRecord
{
    use WeaponJsonTrait;
    use WeaponTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'weapon';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['type_id', 'key', 'name', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id'], 'required'],
            [['type_id', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id'], 'default', 'value' => null],
            [['type_id', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special::class, 'targetAttribute' => ['special_id' => 'id']],
            [['subweapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subweapon::class, 'targetAttribute' => ['subweapon_id' => 'id']],
            [['canonical_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['canonical_id' => 'id']],
            [['main_group_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['main_group_id' => 'id']],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => WeaponType::class, 'targetAttribute' => ['type_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'type_id' => 'Type ID',
            'key' => 'Key',
            'name' => 'Name',
            'subweapon_id' => 'Subweapon ID',
            'special_id' => 'Special ID',
            'canonical_id' => 'Canonical ID',
            'main_group_id' => 'Main Group ID',
        ];
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getBattlePlayers(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getCanonical(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'canonical_id']);
    }

    /**
     * @return ActiveQuery<DeathReason>
     */
    public function getDeathReasons(): ActiveQuery
    {
        return $this->hasMany(DeathReason::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getMainGroup(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'main_group_id']);
    }

    /**
     * @return ActiveQuery<Rule>
     */
    public function getRules(): ActiveQuery
    {
        return $this->hasMany(Rule::class, ['id' => 'rule_id'])->viaTable('stat_weapon', ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<StatWeaponKdWinRate>
     */
    public function getStatWeaponKdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeaponKdWinRate::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponKillDeath>
     */
    public function getStatWeaponKillDeaths(): ActiveQuery
    {
        return $this->hasMany(StatWeaponKillDeath::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponMapTrend>
     */
    public function getStatWeaponMapTrends(): ActiveQuery
    {
        return $this->hasMany(StatWeaponMapTrend::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponUseCountPerWeek>
     */
    public function getStatWeaponUseCountPerWeeks(): ActiveQuery
    {
        return $this->hasMany(StatWeaponUseCountPerWeek::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponUseCount>
     */
    public function getStatWeaponUseCounts(): ActiveQuery
    {
        return $this->hasMany(StatWeaponUseCount::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponVsWeapon>
     */
    public function getStatWeaponVsWeapons(): ActiveQuery
    {
        return $this->hasMany(StatWeaponVsWeapon::class, ['weapon_id_1' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponVsWeapon>
     */
    public function getStatWeaponVsWeapons0(): ActiveQuery
    {
        return $this->hasMany(StatWeaponVsWeapon::class, ['weapon_id_2' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon>
     */
    public function getStatWeapons(): ActiveQuery
    {
        return $this->hasMany(StatWeapon::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Subweapon>
     */
    public function getSubweapon(): ActiveQuery
    {
        return $this->hasOne(Subweapon::class, ['id' => 'subweapon_id']);
    }

    /**
     * @return ActiveQuery<WeaponType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(WeaponType::class, ['id' => 'type_id']);
    }

    /**
     * @return ActiveQuery<UserWeapon>
     */
    public function getUserWeapons(): ActiveQuery
    {
        return $this->hasMany(UserWeapon::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_weapon', ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getVersions(): ActiveQuery
    {
        return $this->hasMany(SplatoonVersion::class, ['id' => 'version_id'])->viaTable('weapon_attack', ['main_weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<WeaponAttack>
     */
    public function getWeaponAttacks(): ActiveQuery
    {
        return $this->hasMany(WeaponAttack::class, ['main_weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(self::class, ['canonical_id' => 'id']);
    }

    /**
     * @return ActiveQuery<self>
     */
    public function getWeapons0(): ActiveQuery
    {
        return $this->hasMany(self::class, ['main_group_id' => 'id']);
    }

    #[Override]
    public static function find(): WeaponQuery
    {
        return new WeaponQuery(self::class);
    }
}
