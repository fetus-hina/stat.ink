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
 * This is the model class for table "stat_x_power_distrib_histogram3".
 *
 * @property int $season_id
 * @property int $rule_id
 * @property int $class_value
 * @property int $users
 *
 * @property Rule3 $rule
 * @property Season3 $season
 */
final class StatXPowerDistribHistogram3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_x_power_distrib_histogram3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['season_id', 'rule_id', 'class_value', 'users'], 'required'],
            [['season_id', 'rule_id', 'class_value', 'users'], 'default', 'value' => null],
            [['season_id', 'rule_id', 'class_value', 'users'], 'integer'],
            [['season_id', 'rule_id', 'class_value'], 'unique', 'targetAttribute' => ['season_id', 'rule_id', 'class_value']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['season_id'], 'exist', 'skipOnError' => true, 'targetClass' => Season3::class, 'targetAttribute' => ['season_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'season_id' => 'Season ID',
            'rule_id' => 'Rule ID',
            'class_value' => 'Class Value',
            'users' => 'Users',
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
}
