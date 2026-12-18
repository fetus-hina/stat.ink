<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "splatfest3_stats_power".
 *
 * @property int $splatfest_id
 * @property int $users
 * @property int $battles
 * @property int $agg_battles
 * @property float|null $average
 * @property float|null $stddev
 * @property float|null $minimum
 * @property float|null $p05
 * @property float|null $p25
 * @property float|null $p50
 * @property float|null $p75
 * @property float|null $p80
 * @property float|null $p95
 * @property float|null $maximum
 * @property int|null $histogram_width
 * @property-read string $last_posted_at
 * @property-write string|ExpressionInterface $last_posted_at
 *
 * @property Splatfest3 $splatfest
 */
final class Splatfest3StatsPower extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest3_stats_power';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['average', 'stddev', 'minimum', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'maximum', 'histogram_width'], 'default', 'value' => null],
            [['splatfest_id', 'users', 'battles', 'agg_battles', 'last_posted_at'], 'required'],
            [['splatfest_id', 'users', 'battles', 'agg_battles', 'histogram_width'], 'default', 'value' => null],
            [['splatfest_id', 'users', 'battles', 'agg_battles', 'histogram_width'], 'integer'],
            [['average', 'stddev', 'minimum', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'maximum'], 'number'],
            [['last_posted_at'], 'safe'],
            [['splatfest_id'], 'unique'],
            [['splatfest_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest3::class, 'targetAttribute' => ['splatfest_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'splatfest_id' => 'Splatfest ID',
            'users' => 'Users',
            'battles' => 'Battles',
            'agg_battles' => 'Agg Battles',
            'average' => 'Average',
            'stddev' => 'Stddev',
            'minimum' => 'Minimum',
            'p05' => 'P05',
            'p25' => 'P25',
            'p50' => 'P50',
            'p75' => 'P75',
            'p80' => 'P80',
            'p95' => 'P95',
            'maximum' => 'Maximum',
            'histogram_width' => 'Histogram Width',
            'last_posted_at' => 'Last Posted At',
        ];
    }

    /**
     * @return ActiveQuery<Splatfest3>
     */
    public function getSplatfest(): ActiveQuery
    {
        return $this->hasOne(Splatfest3::class, ['id' => 'splatfest_id']);
    }
}
