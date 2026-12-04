<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\Battle;
use app\components\helpers\DateTimeHelper;
use stdClass;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_merge;

/**
 * This is the model class for table "schedule2".
 *
 * @property int $id
 * @property int $period
 * @property int $mode_id
 * @property int $rule_id
 *
 * @property Rule2 $rule
 * @property ScheduleMode2 $mode
 * @property ScheduleMap2[] $scheduleMaps
 * @property Map2[] $maps
 */
final class Schedule2 extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'schedule2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['period', 'mode_id', 'rule_id'], 'required'],
            [['period', 'mode_id', 'rule_id'], 'integer'],
            [['period', 'mode_id'], 'unique',
                'targetAttribute' => ['period', 'mode_id'],
                'message' => 'The combination of Period and Mode ID has already been taken.',
            ],
            [['rule_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rule2::class,
                'targetAttribute' => ['rule_id' => 'id'],
            ],
            [['mode_id'], 'exist', 'skipOnError' => true,
                'targetClass' => ScheduleMode2::class,
                'targetAttribute' => ['mode_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'period' => 'Period',
            'mode_id' => 'Mode ID',
            'rule_id' => 'Rule ID',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getRule()
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getMode()
    {
        return $this->hasOne(ScheduleMode2::class, ['id' => 'mode_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getScheduleMaps()
    {
        return $this->hasMany(ScheduleMap2::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getMaps()
    {
        return $this->hasMany(Map2::class, ['id' => 'map_id'])->viaTable('schedule_map2', ['schedule_id' => 'id']);
    }

    public static function getInfo(): stdClass
    {
        $currentPeriod = Battle::calcPeriod2(
            DateTimeHelper::requestTime(),
        );
        $formatter = static fn (int $period): array => array_merge(
            ['_t' => Battle::periodToRange2($period)],
            ArrayHelper::map(
                static::find()
                        ->andWhere(['period' => $period])
                        ->with(['mode', 'rule', 'maps'])
                        ->all(),
                'mode.key',
                static fn (self $model) => (object)[
                    'rule' => $model->rule,
                    'maps' => $model->maps,
                ],
            ),
        );
        return (object)[
            'current' => (object)$formatter($currentPeriod),
            'next' => (object)$formatter($currentPeriod + 1),
        ];
    }
}
