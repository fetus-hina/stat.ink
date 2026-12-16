<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\DateTimeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatfest".
 *
 * @property int $id
 * @property int $region_id
 * @property string $name
 * @property string $start_at
 * @property string $end_at
 * @property int $order
 *
 * @property Region $region
 * @property SplatfestBattleSummary[] $splatfestBattleSummaries
 * @property SplatfestMap[] $splatfestMaps
 * @property SplatfestTeam[] $splatfestTeams
 * @property Team[] $teams
 */
final class Splatfest extends ActiveRecord
{
    public static function findCurrentFest(): ActiveQuery
    {
        $t = DateTimeHelper::isoUtcNow();
        return static::find()
            ->innerJoinWith('region', false)
            ->andWhere(['and',
                ['<=', '{{splatfest}}.[[start_at]]', $t],
                ['>', '{{splatfest}}.[[end_at]]', $t],
            ]);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'splatfest';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['region_id', 'name', 'start_at', 'end_at', 'order'], 'required'],
            [['region_id', 'order'], 'integer'],
            [['start_at', 'end_at'], 'safe'],
            [['name'], 'string', 'max' => 64],
            [['region_id', 'order'], 'unique', 'targetAttribute' => ['region_id', 'order'],
                'message' => 'The combination of  and Region ID has already been taken.',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'region_id' => 'Region ID',
            'name' => 'Name',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'order' => 'Order',
        ];
    }

    /**
     * @return ActiveQuery<Region>
     */
    public function getRegion(): ActiveQuery
    {
        return $this->hasOne(Region::class, ['id' => 'region_id']);
    }

    /**
     * @return ActiveQuery<SplatfestBattleSummary>
     */
    public function getSplatfestBattleSummaries(): ActiveQuery
    {
        return $this->hasMany(SplatfestBattleSummary::class, ['fest_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatfestMap>
     */
    public function getSplatfestMaps(): ActiveQuery
    {
        return $this->hasMany(SplatfestMap::class, ['splatfest_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatfestTeam>
     */
    public function getSplatfestTeams(): ActiveQuery
    {
        return $this->hasMany(SplatfestTeam::class, ['fest_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Team>
     */
    public function getTeams(): ActiveQuery
    {
        return $this->hasMany(Team::class, ['id' => 'team_id'])->viaTable('splatfest_team', ['fest_id' => 'id']);
    }
}
