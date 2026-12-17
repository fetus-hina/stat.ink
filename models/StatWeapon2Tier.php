<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\StatWeapon2TierQuery;
use app\models\traits\StatWeapon2TierTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "stat_weapon2_tier".
 *
 * @property int $id
 * @property int $version_group_id
 * @property-read string $month
 * @property-write string|ExpressionInterface $month
 * @property int $rule_id
 * @property int $weapon_id
 * @property int $players_count
 * @property int $win_count
 * @property float $win_percent
 * @property float $avg_kill
 * @property float $med_kill
 * @property float $stderr_kill
 * @property float $stddev_kill
 * @property float $avg_death
 * @property float $med_death
 * @property float $stderr_death
 * @property float $stddev_death
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Rule2 $rule
 * @property SplatoonVersionGroup2 $versionGroup
 * @property Weapon2 $weapon
 */
final class StatWeapon2Tier extends ActiveRecord
{
    use StatWeapon2TierTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon2_tier';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['version_group_id', 'month', 'rule_id', 'weapon_id', 'players_count', 'win_count', 'win_percent', 'avg_kill', 'med_kill', 'stderr_kill', 'stddev_kill', 'avg_death', 'med_death', 'stderr_death', 'stddev_death', 'updated_at'], 'required'],
            [['version_group_id', 'rule_id', 'weapon_id', 'players_count', 'win_count'], 'default', 'value' => null],
            [['version_group_id', 'rule_id', 'weapon_id', 'players_count', 'win_count'], 'integer'],
            [['month', 'updated_at'], 'safe'],
            [['win_percent', 'avg_kill', 'med_kill', 'stderr_kill', 'stddev_kill', 'avg_death', 'med_death', 'stderr_death', 'stddev_death'], 'number'],
            [['rule_id', 'month', 'version_group_id', 'weapon_id'], 'unique', 'targetAttribute' => ['rule_id', 'month', 'version_group_id', 'weapon_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule2::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['version_group_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersionGroup2::class, 'targetAttribute' => ['version_group_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'version_group_id' => 'Version Group ID',
            'month' => 'Month',
            'rule_id' => 'Rule ID',
            'weapon_id' => 'Weapon ID',
            'players_count' => 'Players Count',
            'win_count' => 'Win Count',
            'win_percent' => 'Win Percent',
            'avg_kill' => 'Avg Kill',
            'med_kill' => 'Med Kill',
            'stderr_kill' => 'Stderr Kill',
            'stddev_kill' => 'Stddev Kill',
            'avg_death' => 'Avg Death',
            'med_death' => 'Med Death',
            'stderr_death' => 'Stderr Death',
            'stddev_death' => 'Stddev Death',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Rule2>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersionGroup2>
     */
    public function getVersionGroup(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersionGroup2::class, ['id' => 'version_group_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    #[Override]
    public static function find(): StatWeapon2TierQuery
    {
        return new StatWeapon2TierQuery(self::class);
    }
}
