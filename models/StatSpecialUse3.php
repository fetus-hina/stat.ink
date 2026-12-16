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
 * This is the model class for table "stat_special_use3".
 *
 * @property int $id
 * @property int $season_id
 * @property int|null $rule_id
 * @property int $special_id
 * @property int $sample_size
 * @property int $win
 * @property float $avg_uses
 * @property float|null $stddev
 * @property int|null $percentile_5
 * @property int|null $percentile_25
 * @property int|null $percentile_50
 * @property int|null $percentile_75
 * @property int|null $percentile_95
 * @property int|null $percentile_100
 *
 * @property Rule3|null $rule
 * @property Season3 $season
 * @property Special3 $special
 */
final class StatSpecialUse3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_special_use3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rule_id', 'stddev', 'percentile_5', 'percentile_25', 'percentile_50', 'percentile_75', 'percentile_95', 'percentile_100'], 'default', 'value' => null],
            [['season_id', 'special_id', 'sample_size', 'win', 'avg_uses'], 'required'],
            [['season_id', 'rule_id', 'special_id', 'sample_size', 'win', 'percentile_5', 'percentile_25', 'percentile_50', 'percentile_75', 'percentile_95', 'percentile_100'], 'default', 'value' => null],
            [['season_id', 'rule_id', 'special_id', 'sample_size', 'win', 'percentile_5', 'percentile_25', 'percentile_50', 'percentile_75', 'percentile_95', 'percentile_100'], 'integer'],
            [['avg_uses', 'stddev'], 'number'],
            [['season_id', 'COALESCE(rule_id, 0)', 'special_id'], 'unique', 'targetAttribute' => ['season_id', 'COALESCE(rule_id, 0)', 'special_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['season_id'], 'exist', 'skipOnError' => true, 'targetClass' => Season3::class, 'targetAttribute' => ['season_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special3::class, 'targetAttribute' => ['special_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'season_id' => 'Season ID',
            'rule_id' => 'Rule ID',
            'special_id' => 'Special ID',
            'sample_size' => 'Sample Size',
            'win' => 'Win',
            'avg_uses' => 'Avg Uses',
            'stddev' => 'Stddev',
            'percentile_5' => 'Percentile 5',
            'percentile_25' => 'Percentile 25',
            'percentile_50' => 'Percentile 50',
            'percentile_75' => 'Percentile 75',
            'percentile_95' => 'Percentile 95',
            'percentile_100' => 'Percentile 100',
        ];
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

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special3::class, ['id' => 'special_id']);
    }
}
