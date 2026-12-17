<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\RuleJsonTrait;
use app\models\traits\RuleTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rule".
 *
 * @property int $id
 * @property int $mode_id
 * @property string $key
 * @property string $name
 * @property string $short_name
 *
 * @property Battle[] $battles
 * @property Knockout[] $knockouts
 * @property Map[] $maps
 * @property GameMode $mode
 * @property PeriodMap[] $periodMaps
 * @property SplapiRule[] $splapiRules
 * @property StatWeaponBattleCount|null $statWeaponBattleCount
 * @property StatWeaponKdWinRate[] $statWeaponKdWinRates
 * @property StatWeaponKillDeath[] $statWeaponKillDeaths
 * @property StatWeaponMapTrend[] $statWeaponMapTrends
 * @property StatWeaponUseCountPerWeek[] $statWeaponUseCountPerWeeks
 * @property StatWeaponUseCount[] $statWeaponUseCounts
 * @property StatWeaponVsWeapon[] $statWeaponVsWeapons
 * @property StatWeapon[] $statWeapons
 * @property Weapon[] $weapons
 */
final class Rule extends ActiveRecord
{
    use RuleJsonTrait;
    use RuleTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'rule';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['mode_id', 'key', 'name', 'short_name'], 'required'],
            [['mode_id'], 'default', 'value' => null],
            [['mode_id'], 'integer'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['mode_id'], 'exist', 'skipOnError' => true, 'targetClass' => GameMode::class, 'targetAttribute' => ['mode_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'mode_id' => 'Mode ID',
            'key' => 'Key',
            'name' => 'Name',
            'short_name' => 'Short Name',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout>
     */
    public function getKnockouts(): ActiveQuery
    {
        return $this->hasMany(Knockout::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Map>
     */
    public function getMaps(): ActiveQuery
    {
        return $this->hasMany(Map::class, ['id' => 'map_id'])->viaTable('knockout', ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GameMode>
     */
    public function getMode(): ActiveQuery
    {
        return $this->hasOne(GameMode::class, ['id' => 'mode_id']);
    }

    /**
     * @return ActiveQuery<PeriodMap>
     */
    public function getPeriodMaps(): ActiveQuery
    {
        return $this->hasMany(PeriodMap::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplapiRule>
     */
    public function getSplapiRules(): ActiveQuery
    {
        return $this->hasMany(SplapiRule::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponBattleCount>
     */
    public function getStatWeaponBattleCount(): ActiveQuery
    {
        return $this->hasOne(StatWeaponBattleCount::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponKdWinRate>
     */
    public function getStatWeaponKdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeaponKdWinRate::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponKillDeath>
     */
    public function getStatWeaponKillDeaths(): ActiveQuery
    {
        return $this->hasMany(StatWeaponKillDeath::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponMapTrend>
     */
    public function getStatWeaponMapTrends(): ActiveQuery
    {
        return $this->hasMany(StatWeaponMapTrend::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponUseCountPerWeek>
     */
    public function getStatWeaponUseCountPerWeeks(): ActiveQuery
    {
        return $this->hasMany(StatWeaponUseCountPerWeek::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponUseCount>
     */
    public function getStatWeaponUseCounts(): ActiveQuery
    {
        return $this->hasMany(StatWeaponUseCount::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponVsWeapon>
     */
    public function getStatWeaponVsWeapons(): ActiveQuery
    {
        return $this->hasMany(StatWeaponVsWeapon::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon>
     */
    public function getStatWeapons(): ActiveQuery
    {
        return $this->hasMany(StatWeapon::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon::class, ['id' => 'weapon_id'])->viaTable('stat_weapon', ['rule_id' => 'id']);
    }
}
