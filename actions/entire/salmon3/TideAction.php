<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\salmon3;

use Yii;
use app\models\BigrunMap3;
use app\models\SalmonEvent3;
use app\models\SalmonMap3;
use app\models\SalmonWaterLevel2;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Query;
use yii\db\Transaction;
use yii\helpers\ArrayHelper;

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
        return ArrayHelper::index(
            BigrunMap3::find()->orderBy(['name' => SORT_ASC])->all($db),
            'id',
        );
    }

    /**
     * @return list<MapTideStats>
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

        return MapTideStats::listFromRows($data);
    }

    /**
     * @return array<int, SalmonMap3>
     */
    private function getMaps(Connection $db): array
    {
        return ArrayHelper::index(
            SalmonMap3::find()->orderBy(['name' => SORT_ASC])->all($db),
            'id',
        );
    }

    /**
     * @return array<int, SalmonWaterLevel2>
     */
    private function getTides(Connection $db): array
    {
        return ArrayHelper::index(
            SalmonWaterLevel2::find()->orderBy(['id' => SORT_ASC])->all($db),
            'id',
        );
    }

    /**
     * @return array<int, SalmonEvent3>
     */
    private function getEvents(Connection $db): array
    {
        return ArrayHelper::index(
            SalmonEvent3::find()->orderBy(['id' => SORT_ASC])->all($db),
            'id',
        );
    }
}
