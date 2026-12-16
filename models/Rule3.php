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
 * This is the model class for table "rule3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 * @property int $rank
 * @property int $group_id
 *
 * @property Battle3[] $battle3s
 * @property EventSchedule3[] $eventSchedule3s
 * @property RuleGroup3 $group
 * @property Knockout3Histogram[] $knockout3Histograms
 * @property Knockout3[] $knockout3s
 * @property Rule3Alias[] $rule3Aliases
 * @property Schedule3[] $schedule3s
 * @property Season3[] $seasons
 * @property StatAbility3XUsage[] $statAbility3XUsages
 * @property StatKdWinRate3[] $statKdWinRate3s
 * @property StatMatchingRangeDiff3[] $statMatchingRangeDiff3s
 * @property StatMatchingRangeSpread3[] $statMatchingRangeSpread3s
 * @property StatMatchingRangeSpreadDiff3[] $statMatchingRangeSpreadDiff3s
 * @property StatMatchingRangeTeam3[] $statMatchingRangeTeam3s
 * @property StatSpecialUse3[] $statSpecialUse3s
 * @property StatSpecialUseCount3[] $statSpecialUseCount3s
 * @property StatStealthJumpEquipment3[] $statStealthJumpEquipment3s
 * @property StatWeapon3AssistPerVersion[] $statWeapon3AssistPerVersions
 * @property StatWeapon3Assist[] $statWeapon3Assists
 * @property StatWeapon3DeathPerVersion[] $statWeapon3DeathPerVersions
 * @property StatWeapon3Death[] $statWeapon3Deaths
 * @property StatWeapon3InkedPerVersion[] $statWeapon3InkedPerVersions
 * @property StatWeapon3Inked[] $statWeapon3Inkeds
 * @property StatWeapon3KillOrAssistPerVersion[] $statWeapon3KillOrAssistPerVersions
 * @property StatWeapon3KillOrAssist[] $statWeapon3KillOrAssists
 * @property StatWeapon3KillPerVersion[] $statWeapon3KillPerVersions
 * @property StatWeapon3Kill[] $statWeapon3Kills
 * @property StatWeapon3SpecialPerVersion[] $statWeapon3SpecialPerVersions
 * @property StatWeapon3Special[] $statWeapon3Specials
 * @property StatWeapon3UsagePerVersion[] $statWeapon3UsagePerVersions
 * @property StatWeapon3Usage[] $statWeapon3Usages
 * @property StatWeapon3XUsagePerVersion[] $statWeapon3XUsagePerVersions
 * @property StatWeapon3XUsage[] $statWeapon3XUsages
 * @property StatXPowerDistribAbstract3[] $statXPowerDistribAbstract3s
 * @property StatXPowerDistribHistogram3[] $statXPowerDistribHistogram3s
 * @property UserBadge3Rule[] $userBadge3Rules
 * @property UserStat3XMatch[] $userStat3XMatches
 * @property User[] $users
 * @property User[] $users0
 */
final class Rule3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'rule3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'short_name', 'rank', 'group_id'], 'required'],
            [['rank', 'group_id'], 'default', 'value' => null],
            [['rank', 'group_id'], 'integer'],
            [['key', 'name', 'short_name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => RuleGroup3::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'short_name' => 'Short Name',
            'rank' => 'Rank',
            'group_id' => 'Group ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getEventSchedule3s(): ActiveQuery
    {
        return $this->hasMany(EventSchedule3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<RuleGroup3>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(RuleGroup3::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<Knockout3Histogram>
     */
    public function getKnockout3Histograms(): ActiveQuery
    {
        return $this->hasMany(Knockout3Histogram::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout3>
     */
    public function getKnockout3s(): ActiveQuery
    {
        return $this->hasMany(Knockout3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule3Alias>
     */
    public function getRule3Aliases(): ActiveQuery
    {
        return $this->hasMany(Rule3Alias::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Schedule3>
     */
    public function getSchedule3s(): ActiveQuery
    {
        return $this->hasMany(Schedule3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Season3>
     */
    public function getSeasons(): ActiveQuery
    {
        return $this->hasMany(Season3::class, ['id' => 'season_id'])->viaTable('stat_x_power_distrib_abstract3', ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatAbility3XUsage>
     */
    public function getStatAbility3XUsages(): ActiveQuery
    {
        return $this->hasMany(StatAbility3XUsage::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatKdWinRate3>
     */
    public function getStatKdWinRate3s(): ActiveQuery
    {
        return $this->hasMany(StatKdWinRate3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeDiff3>
     */
    public function getStatMatchingRangeDiff3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeDiff3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeSpread3>
     */
    public function getStatMatchingRangeSpread3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeSpread3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeSpreadDiff3>
     */
    public function getStatMatchingRangeSpreadDiff3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeSpreadDiff3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatMatchingRangeTeam3>
     */
    public function getStatMatchingRangeTeam3s(): ActiveQuery
    {
        return $this->hasMany(StatMatchingRangeTeam3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSpecialUse3>
     */
    public function getStatSpecialUse3s(): ActiveQuery
    {
        return $this->hasMany(StatSpecialUse3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSpecialUseCount3>
     */
    public function getStatSpecialUseCount3s(): ActiveQuery
    {
        return $this->hasMany(StatSpecialUseCount3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatStealthJumpEquipment3>
     */
    public function getStatStealthJumpEquipment3s(): ActiveQuery
    {
        return $this->hasMany(StatStealthJumpEquipment3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3AssistPerVersion>
     */
    public function getStatWeapon3AssistPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3AssistPerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Assist>
     */
    public function getStatWeapon3Assists(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Assist::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3DeathPerVersion>
     */
    public function getStatWeapon3DeathPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3DeathPerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Death>
     */
    public function getStatWeapon3Deaths(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Death::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3InkedPerVersion>
     */
    public function getStatWeapon3InkedPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3InkedPerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Inked>
     */
    public function getStatWeapon3Inkeds(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Inked::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3KillOrAssistPerVersion>
     */
    public function getStatWeapon3KillOrAssistPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3KillOrAssistPerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3KillOrAssist>
     */
    public function getStatWeapon3KillOrAssists(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3KillOrAssist::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3KillPerVersion>
     */
    public function getStatWeapon3KillPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3KillPerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Kill>
     */
    public function getStatWeapon3Kills(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Kill::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3SpecialPerVersion>
     */
    public function getStatWeapon3SpecialPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3SpecialPerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Special>
     */
    public function getStatWeapon3Specials(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Special::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3UsagePerVersion>
     */
    public function getStatWeapon3UsagePerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3UsagePerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3Usage>
     */
    public function getStatWeapon3Usages(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3Usage::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3XUsagePerVersion>
     */
    public function getStatWeapon3XUsagePerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3XUsagePerVersion::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3XUsage>
     */
    public function getStatWeapon3XUsages(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3XUsage::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatXPowerDistribAbstract3>
     */
    public function getStatXPowerDistribAbstract3s(): ActiveQuery
    {
        return $this->hasMany(StatXPowerDistribAbstract3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatXPowerDistribHistogram3>
     */
    public function getStatXPowerDistribHistogram3s(): ActiveQuery
    {
        return $this->hasMany(StatXPowerDistribHistogram3::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Rule>
     */
    public function getUserBadge3Rules(): ActiveQuery
    {
        return $this->hasMany(UserBadge3Rule::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat3XMatch>
     */
    public function getUserStat3XMatches(): ActiveQuery
    {
        return $this->hasMany(UserStat3XMatch::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_badge3_rule', ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers0(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_stat3_x_match', ['rule_id' => 'id']);
    }
}
