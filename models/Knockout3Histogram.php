<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "knockout3_histogram".
 *
 * @property int $id
 * @property int $season_id
 * @property int $rule_id
 * @property int|null $map_id
 * @property int $class_value
 * @property int $count
 *
 * @property Map3|null $map
 * @property Rule3 $rule
 * @property Season3 $season
 */
final class Knockout3Histogram extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'knockout3_histogram';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['map_id'], 'default', 'value' => null],
            [['season_id', 'rule_id', 'class_value', 'count'], 'required'],
            [['season_id', 'rule_id', 'map_id', 'class_value', 'count'], 'default', 'value' => null],
            [['season_id', 'rule_id', 'map_id', 'class_value', 'count'], 'integer'],
            [['season_id', 'rule_id', 'COALESCE(map_id, 0)', 'class_value'], 'unique', 'targetAttribute' => ['season_id', 'rule_id', 'COALESCE(map_id, 0)', 'class_value']],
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
            'class_value' => 'Class Value',
            'count' => 'Count',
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
