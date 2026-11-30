<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\salmon3;

use Yii;
use app\components\helpers\TypeHelper;
use app\models\BigrunMap3;
use app\models\SalmonEvent3;
use app\models\SalmonMap3;
use app\models\SalmonWaterLevel2;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Query;
use yii\db\Transaction;
use yii\helpers\ArrayHelper;

use function array_values;
use function sprintf;

use const SORT_ASC;

final class TideAction extends Action
{
    public function run(): string
    {
        return Yii::$app->db->transaction(
            fn (Connection $db): string => $this->controller->render('salmon3/tide', [
                'bigMaps' => $this->getBigMaps($db),
                'events' => $this->getEvents($db),
                'mapTides' => $this->getMapTides($db),
                'maps' => $this->getMaps($db),
                'tides' => $this->getTides($db),
            ]),
            Transaction::READ_COMMITTED,
        );
    }

    /**
     * @return array<int, BigrunMap3>
     */
    private function getBigMaps(Connection $db): array
    {
        return ArrayHelper::map(
            BigrunMap3::find()->orderBy(['name' => SORT_ASC])->all(),
            'id',
            fn (BigrunMap3 $v): BigrunMap3 => $v,
        );
    }

    /**
     * @return list<SalmonMapTide3>
     */
    private function getMapTides(Connection $db): array
    {
        $data = new Query()
            ->select([
                'stage_id' => '{{%stat_salmon3_tide_event}}.[[stage_id]]',
                'big_stage_id' => '{{%stat_salmon3_tide_event}}.[[big_stage_id]]',
                'tide_id' => '{{%stat_salmon3_tide_event}}.[[tide_id]]',
                'jobs' => 'SUM({{%stat_salmon3_tide_event}}.[[jobs]])',
                'cleared' => 'SUM({{%stat_salmon3_tide_event}}.[[cleared]])',
            ])
            ->from('{{%stat_salmon3_tide_event}}')
            ->groupBy([
                '{{%stat_salmon3_tide_event}}.[[stage_id]]',
                '{{%stat_salmon3_tide_event}}.[[big_stage_id]]',
                '{{%stat_salmon3_tide_event}}.[[tide_id]]',
            ])
            ->orderBy([
                'stage_id' => SORT_ASC,
                'big_stage_id' => SORT_ASC,
                'tide_id' => SORT_ASC,
            ])
            ->all($db);

        $results = [];
        foreach ($data as $row) {
            $stageId = TypeHelper::intOrNull($row['stage_id']);
            $bigStageId = TypeHelper::intOrNull($row['big_stage_id']);
            $tideId = TypeHelper::int($row['tide_id']);
            $jobs = TypeHelper::int($row['jobs']);
            $cleared = TypeHelper::int($row['cleared']);
            $tmpId = sprintf('%d-%d', $stageId ?? 0, $bigStageId ?? 0);
            if (!isset($results[$tmpId])) {
                $results[$tmpId] = [
                    'stage_id' => $stageId,
                    'big_stage_id' => $bigStageId,
                    'total' => 0,
                    'clear' => 0,
                    'tides' => [],
                    'clears' => [],
                ];
            }

            $results[$tmpId]['total'] += $jobs;
            $results[$tmpId]['clear'] += $cleared;
            $results[$tmpId]['tides'][$tideId] = $jobs;
            $results[$tmpId]['clears'][$tideId] = $cleared;
        }

        return array_values($results);
    }

    /**
     * @return array<int, SalmonMap3>
     */
    private function getMaps(Connection $db): array
    {
        return ArrayHelper::map(
            SalmonMap3::find()->orderBy(['name' => SORT_ASC])->all(),
            'id',
            fn (SalmonMap3 $v): SalmonMap3 => $v,
        );
    }

    /**
     * @return array<int, SalmonWaterLevel2>
     */
    private function getTides(Connection $db): array
    {
        return ArrayHelper::map(
            SalmonWaterLevel2::find()->orderBy(['id' => SORT_ASC])->all($db),
            'id',
            fn (SalmonWaterLevel2 $model): SalmonWaterLevel2 => $model,
        );
    }

    /**
     * @return array<int, SalmonEvent3>
     */
    private function getEvents(Connection $db): array
    {
        return ArrayHelper::map(
            SalmonEvent3::find()->orderBy(['id' => SORT_ASC])->all($db),
            'id',
            fn (SalmonEvent3 $model): SalmonEvent3 => $model,
        );
    }
}
