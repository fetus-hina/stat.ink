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
 * This is the model class for table "knockout3".
 *
 * @property int $id
 * @property int $season_id
 * @property int $rule_id
 * @property int|null $map_id
 * @property int $battles
 * @property int $knockout
 * @property float|null $avg_battle_time
 * @property float|null $stddev_battle_time
 * @property float|null $avg_knockout_time
 * @property float|null $stddev_knockout_time
 * @property int|null $histogram_width
 *
 * @property Map3|null $map
 * @property Rule3 $rule
 * @property Season3 $season
 */
final class Knockout3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'knockout3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['map_id', 'avg_battle_time', 'stddev_battle_time', 'avg_knockout_time', 'stddev_knockout_time', 'histogram_width'], 'default', 'value' => null],
            [['season_id', 'rule_id', 'battles', 'knockout'], 'required'],
            [['season_id', 'rule_id', 'map_id', 'battles', 'knockout', 'histogram_width'], 'default', 'value' => null],
            [['season_id', 'rule_id', 'map_id', 'battles', 'knockout', 'histogram_width'], 'integer'],
            [['avg_battle_time', 'stddev_battle_time', 'avg_knockout_time', 'stddev_knockout_time'], 'number'],
            [['season_id', 'rule_id', 'COALESCE(map_id, 0)'], 'unique', 'targetAttribute' => ['season_id', 'rule_id', 'COALESCE(map_id, 0)']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map3::class, 'targetAttribute' => ['map_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['season_id'], 'exist', 'skipOnError' => true, 'targetClass' => Season3::class, 'targetAttribute' => ['season_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'season_id' => 'Season ID',
            'rule_id' => 'Rule ID',
            'map_id' => 'Map ID',
            'battles' => 'Battles',
            'knockout' => 'Knockout',
            'avg_battle_time' => 'Avg Battle Time',
            'stddev_battle_time' => 'Stddev Battle Time',
            'avg_knockout_time' => 'Avg Knockout Time',
            'stddev_knockout_time' => 'Stddev Knockout Time',
            'histogram_width' => 'Histogram Width',
        ];
    }

    /**
     * @return ActiveQuery<Map3>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map3::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<Season3>
     */
    public function getSeason(): ActiveQuery
    {
        return $this->hasOne(Season3::class, ['id' => 'season_id']);
    }
}
