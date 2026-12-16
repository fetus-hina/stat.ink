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
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "season3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property-read string $start_at
 * @property-write string|ExpressionInterface $start_at
 * @property-read string $end_at
 * @property-write string|ExpressionInterface $end_at
 * @property string $term
 *
 * @property Knockout3Histogram[] $knockout3Histograms
 * @property Knockout3[] $knockout3s
 * @property Rule3[] $rules
 * @property StatAbility3XUsage[] $statAbility3XUsages
 * @property StatKdWinRate3[] $statKdWinRate3s
 * @property StatMatchingRangeDiff3[] $statMatchingRangeDiff3s
 * @property StatMatchingRangeSpread3[] $statMatchingRangeSpread3s
 * @property StatMatchingRangeSpreadDiff3[] $statMatchingRangeSpreadDiff3s
 * @property StatMatchingRangeTeam3[] $statMatchingRangeTeam3s
 * @property StatSpecialUse3[] $statSpecialUse3s
 * @property StatSpecialUseCount3[] $statSpecialUseCount3s
 * @property StatStealthJumpEquipment3[] $statStealthJumpEquipment3s
 * @property StatWeapon3Assist[] $statWeapon3Assists
 * @property StatWeapon3Death[] $statWeapon3Deaths
 * @property StatWeapon3Inked[] $statWeapon3Inkeds
 * @property StatWeapon3KillOrAssist[] $statWeapon3KillOrAssists
 * @property StatWeapon3Kill[] $statWeapon3Kills
 * @property StatWeapon3Special[] $statWeapon3Specials
 * @property StatWeapon3Usage[] $statWeapon3Usages
 * @property StatWeapon3XUsage[] $statWeapon3XUsages
 * @property StatXPowerDistribAbstract3[] $statXPowerDistribAbstract3s
 * @property StatXPowerDistribHistogram3[] $statXPowerDistribHistogram3s
 * @property XMatchingGroupVersion3[] $xMatchingGroupVersion3s
 */
final class Season3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'season3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'start_at', 'end_at', 'term'], 'required'],
            [['start_at', 'end_at'], 'safe'],
            [['term'], 'string'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'term' => 'Term',
        ];
    }

    /**
     * @return ActiveQuery<Knockout3Histogram>
     */
    public function getKnockout3Histograms(): ActiveQuery
    {
        return $this->hasMany(Knockout3Histogram::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout3>
     */
    public function getKnockout3s(): ActiveQuery
    {
        return $this->hasMany(Knockout3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRules(): ActiveQuery
    {
        return $this->hasMany(Rule3::class, ['id' => 'rule_id'])->viaTable('stat_x_power_distrib_abstract3', ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatAbility3XUsage>
     */
    public function getStatAbility3XUsages(): ActiveQuery
    {
        return $this->hasMany(StatAbility3XUsage::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatKdWinRate3>
     */
    public function getStatKdWinRate3s(): ActiveQuery
    {
        return $this->hasMany(StatKdWinRate3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeDiff3>
     */
    public function getStatMatchingRangeDiff3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeDiff3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeSpread3>
     */
    public function getStatMatchingRangeSpread3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeSpread3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeSpreadDiff3>
     */
    public function getStatMatchingRangeSpreadDiff3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeSpreadDiff3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeTeam3>
     */
    public function getStatMatchingRangeTeam3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeTeam3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSpecialUse3>
     */
    public function getStatSpecialUse3s(): ActiveQuery
    {
        return $this->hasMany(StatSpecialUse3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSpecialUseCount3>
     */
    public function getStatSpecialUseCount3s(): ActiveQuery
    {
        return $this->hasMany(StatSpecialUseCount3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatStealthJumpEquipment3>
     */
    public function getStatStealthJumpEquipment3s(): ActiveQuery
    {
        return $this->hasMany(StatStealthJumpEquipment3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Assist>
     */
    public function getStatWeapon3Assists(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Assist::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Death>
     */
    public function getStatWeapon3Deaths(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Death::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Inked>
     */
    public function getStatWeapon3Inkeds(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Inked::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3KillOrAssist>
     */
    public function getStatWeapon3KillOrAssists(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3KillOrAssist::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Kill>
     */
    public function getStatWeapon3Kills(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Kill::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Special>
     */
    public function getStatWeapon3Specials(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Special::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Usage>
     */
    public function getStatWeapon3Usages(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Usage::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3XUsage>
     */
    public function getStatWeapon3XUsages(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3XUsage::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatXPowerDistribAbstract3>
     */
    public function getStatXPowerDistribAbstract3s(): ActiveQuery
    {
        return $this->hasMany(StatXPowerDistribAbstract3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatXPowerDistribHistogram3>
     */
    public function getStatXPowerDistribHistogram3s(): ActiveQuery
    {
        return $this->hasMany(StatXPowerDistribHistogram3::class, ['season_id' => 'id']);
    }

    /**
     * @return ActiveQuery<XMatchingGroupVersion3>
     */
    public function getXMatchingGroupVersion3s(): ActiveQuery
    {
        return $this->hasMany(XMatchingGroupVersion3::class, ['minimum_season_id' => 'id']);
    }
}
