<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\models\Schedule2;
use app\models\ScheduleMap2;
use stdClass;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

use function array_merge;

/**
 * Implements what gii does not generate for Schedule2
 *
 * @property ScheduleMap2[] $scheduleMaps
 */
#[InjectTo([Schedule2::class])]
trait Schedule2Trait
{
    /**
     * @return ActiveQuery<ScheduleMap2>
     */
    public function getScheduleMaps(): ActiveQuery
    {
        return $this->hasMany(ScheduleMap2::class, ['schedule_id' => 'id']);
    }

    public static function getInfo(): stdClass
    {
        $currentPeriod = BattleHelper::calcPeriod2(
            DateTimeHelper::requestTime(),
        );
        $formatter = static fn (int $period): array => array_merge(
            ['_t' => BattleHelper::periodToRange2($period)],
            ArrayHelper::map(
                static::find()
                        ->andWhere(['period' => $period])
                        ->with(['mode', 'rule', 'maps'])
                        ->all(),
                'mode.key',
                static fn (self $model): stdClass => (object)[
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
