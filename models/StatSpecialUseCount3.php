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

/**
 * This is the model class for table "stat_special_use_count3".
 *
 * @property int $season_id
 * @property int $special_id
 * @property int $rule_id
 * @property int $use_count
 * @property int $sample_size
 * @property int $win
 *
 * @property Rule3 $rule
 * @property Season3 $season
 * @property Special3 $special
 */
final class StatSpecialUseCount3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_special_use_count3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['season_id', 'special_id', 'rule_id', 'use_count', 'sample_size', 'win'], 'required'],
            [['season_id', 'special_id', 'rule_id', 'use_count', 'sample_size', 'win'], 'default', 'value' => null],
            [['season_id', 'special_id', 'rule_id', 'use_count', 'sample_size', 'win'], 'integer'],
            [['season_id', 'special_id', 'rule_id', 'use_count'], 'unique', 'targetAttribute' => ['season_id', 'special_id', 'rule_id', 'use_count']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['season_id'], 'exist', 'skipOnError' => true, 'targetClass' => Season3::class, 'targetAttribute' => ['season_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special3::class, 'targetAttribute' => ['special_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'season_id' => 'Season ID',
            'special_id' => 'Special ID',
            'rule_id' => 'Rule ID',
            'use_count' => 'Use Count',
            'sample_size' => 'Sample Size',
            'win' => 'Win',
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
