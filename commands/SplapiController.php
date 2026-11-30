<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\commands;

use Exception;
use Override;
use Yii;
use app\components\helpers\Battle;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\GameMode;
use app\models\PeriodMap;
use app\models\Rule;
use app\models\SplapiMap;
use app\models\SplapiRule;
use app\models\Splatfest;
use app\models\SplatfestMap;
use stdClass;
use yii\console\Controller;
use yii\helpers\Json;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;
use yii\httpclient\Exception as HttpClientException;

use function array_filter;
use function array_map;
use function count;
use function gmdate;
use function printf;
use function sprintf;
use function strtotime;
use function time;
use function usort;

class SplapiController extends Controller
{
    #[Override]
    public function init(): void
    {
        Yii::$app->timeZone = 'Asia/Tokyo';
    }

    public function actionMapUpdateAll(): void
    {
        $transaction = Yii::$app->db->beginTransaction();
        PeriodMap::deleteAll();
        SplatfestMap::deleteAll([
            'splatfest_id' => array_map(
                fn (Splatfest $fest) => $fest->id,
                Splatfest::find()
                    ->innerJoinWith(['region'])
                    ->andWhere(['{{region}}.[[key]]' => 'jp'])
                    ->all(),
            ),
        ]);
        $this->mapUpdateRegular();
        $this->mapUpdateGachi();
        $this->mapUpdateSplatfest();
        $transaction->commit();
    }

    public function actionMapUpdate(): void
    {
        $transaction = Yii::$app->db->beginTransaction();
        $this->mapUpdateRegular();
        $this->mapUpdateGachi();
        $this->mapUpdateSplatfest();
        $transaction->commit();
    }

    public function actionMapUpdateSplatfest(): void
    {
        $transaction = Yii::$app->db->beginTransaction();
        $this->mapUpdateSplatfest();
        $transaction->commit();
    }

    private function mapUpdateRegular(): void
    {
        echo "regular...\n";
        $latestPeriod = $this->getLatestPeriod(
            TypeHelper::instanceOf(GameMode::findOne(['key' => 'regular']), GameMode::class),
        );
        $currntPeriod = Battle::calcPeriod(time());
        $futureOnly = ($latestPeriod >= $currntPeriod);
        $json = array_filter(
            array_map(
                function ($item) {
                    $item->period = $item->start
                        |> strtotime(...)
                        |> Battle::calcPeriod(...);
                    return $item;
                },
                TypeHelper::arrayOf(
                    TypeHelper::instanceOf(
                        $this->queryJson(
                            $futureOnly
                                ? 'https://splapi.fetus.jp/regular/next_all'
                                : 'https://splapi.fetus.jp/regular',
                        ),
                        stdClass::class,
                    )->result ?? null,
                    stdClass::class,
                ),
            ),
            fn ($item) => $item->period > $latestPeriod,
        );

        if (!$json) {
            echo "no data updated.\n";
            return;
        }

        printf("count(new_data) = %d\n", count($json));
        usort($json, fn ($a, $b) => $a->period - $b->period);

        echo "Converting to insert data...\n";
        $map = $this->getMapTable();
        $rule_id = TypeHelper::instanceOf(Rule::findOne(['key' => 'nawabari']), Rule::class)->id;
        $insert = [];
        foreach ($json as $item) {
            foreach ($item->maps as $mapName) {
                if (isset($map[$mapName])) {
                    $insert[] = [
                        $item->period,
                        $rule_id,
                        $map[$mapName],
                    ];
                } else {
                    echo "Unknown map name: {$mapName}\n";
                }
            }
        }

        echo "inserting...\n";
        Yii::$app->db->createCommand()->batchInsert(
            PeriodMap::tableName(),
            ['period', 'rule_id', 'map_id'],
            $insert,
        )->execute();
        echo "done.\n";
    }

    private function mapUpdateGachi(): void
    {
        echo "gachi...\n";
        $gameMode = TypeHelper::instanceOf(GameMode::findOne(['key' => 'gachi']), GameMode::class);
        $latestPeriod = $this->getLatestPeriod($gameMode);
        $currntPeriod = Battle::calcPeriod(time());
        $futureOnly = ($latestPeriod >= $currntPeriod);
        $json = array_filter(
            array_map(
                function ($item) {
                    $item->period = $item->start
                        |> strtotime(...)
                        |> Battle::calcPeriod(...);
                    return $item;
                },
                TypeHelper::arrayOf(
                    TypeHelper::instanceOf(
                        $this->queryJson(
                            $futureOnly
                                ? 'https://splapi.fetus.jp/gachi/next_all'
                                : 'https://splapi.fetus.jp/gachi',
                        ),
                        stdClass::class,
                    )->result ?? null,
                    stdClass::class,
                ),
            ),
            fn ($item) => $item->period > $latestPeriod,
        );

        if (!$json) {
            echo "no data updated.\n";
            return;
        }

        printf("count(new_data) = %d\n", count($json));
        usort($json, fn ($a, $b) => $a->period - $b->period);

        echo "Converting to insert data...\n";
        $map = $this->getMapTable();
        $rule = $this->getRuleTable($gameMode);
        $insert = [];
        foreach ($json as $item) {
            if (!isset($rule[$item->rule])) {
                echo "Unknown rule name: {$item->rule}\n";
                continue;
            }
            foreach ($item->maps as $mapName) {
                if (isset($map[$mapName])) {
                    $insert[] = [
                        $item->period,
                        $rule[$item->rule],
                        $map[$mapName],
                    ];
                } else {
                    echo "Unknown map name: {$mapName}\n";
                }
            }
        }

        echo "inserting...\n";
        Yii::$app->db->createCommand()->batchInsert(
            PeriodMap::tableName(),
            ['period', 'rule_id', 'map_id'],
            $insert,
        )->execute();
        echo "done.\n";
    }

    private function getLatestPeriod(GameMode $gameMode): int
    {
        $o = PeriodMap::find()
            ->andWhere([
                'in',
                'rule_id',
                array_map(
                    fn ($a) => $a->id,
                    $gameMode->rules,
                ),
            ])
            ->orderBy('{{period_map}}.[[period]] DESC')
            ->limit(1)
            ->one();
        return $o ? $o->period : 0;
    }

    private function mapUpdateSplatfest(): void
    {
        if (!$this->needUpdateSplatfest()) {
            return;
        }

        echo "splatfest...\n";

        $json = TypeHelper::instanceOf($this->queryJson('https://splapi.fetus.jp/fes'), stdClass::class);
        foreach (TypeHelper::arrayOf($json->result ?? null, stdClass::class) as $data) {
            $start_at = strtotime($data->start);
            $end_at = strtotime($data->end);
            $t = gmdate('Y-m-d\TH:i:sP', (int)(($start_at + $end_at) / 2));
            $fest = Splatfest::find()
                ->innerJoinWith('region', false)
                ->andWhere(['and',
                    ['{{region}}.[[key]]' => 'jp'],
                    ['<=', '{{splatfest}}.[[start_at]]', $t],
                    ['>', '{{splatfest}}.[[end_at]]', $t],
                ])
                ->one();
            if (!$fest) {
                continue;
            }
            if ($fest->getSplatfestMaps()->count() > 0) {
                continue;
            }
            echo 'new data for [' . $fest->name . "]\n";
            if (!$maps = SplapiMap::findAll(['name' => $data->maps])) {
                echo "  no map data available...\n";
                continue;
            }
            foreach ($maps as $map) {
                $o = new SplatfestMap();
                $o->attributes = [
                    'splatfest_id' => $fest->id,
                    'map_id' => $map->map_id,
                ];
                if (!$o->save()) {
                    throw new Exception('Save failed');
                }
            }
        }
    }

    private function needUpdateSplatfest(): bool
    {
        // データが何もなければ取得が必要
        $count = SplatfestMap::find()
            ->innerJoinWith(['splatfest', 'splatfest.region'])
            ->andWhere(['{{region}}.[[key]]' => 'jp'])
            ->count();
        if ($count < 1) {
            return true;
        }

        // 今がフェス中でなければ不要
        $now = gmdate(
            'Y-m-d\TH:i:sP',
            DateTimeHelper::requestTime(),
        );
        $fest = Splatfest::find()
            ->innerJoinWith('region', false)
            ->andWhere(['and',
                ['{{region}}.[[key]]' => 'jp'],
                ['<=', '{{splatfest}}.[[start_at]]', $now],
                ['>', '{{splatfest}}.[[end_at]]', $now],
            ])
            ->one();
        if (!$fest) {
            return false;
        }

        // マップ情報をもっていれば不要
        $count = SplatfestMap::find()
            ->andWhere(['{{splatfest_map}}.[[splatfest_id]]' => $fest->id])
            ->count();
        return $count < 1;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function queryJson(string $url, array $data = []): mixed
    {
        echo "Querying {$url} ...\n";
        $client = Yii::createObject([
            'class' => HttpClient::class,
            'transport' => Yii::createObject(['class' => CurlTransport::class]),
        ]);
        try {
            $response = $client->createRequest()
                ->setOptions([
                    'timeout' => 30,
                    'userAgent' => sprintf(
                        '%s/%s (+%s)',
                        'stat.ink',
                        Yii::$app->version,
                        'https://github.com/fetus-hina/stat.ink',
                    ),
                    'followLocation' => true,
                    'maxRedirects' => 5,
                ])
                ->setMethod('get')
                ->setUrl($url)
                ->setData($data)
                ->send();
        } catch (HttpClientException $e) {
            throw new Exception("Request failed: url={$url}, msg={$e->getMessage()}", 0, $e);
        }
        if (!$response->isOk) {
            throw new Exception("Request failed: url={$url}, code={$response->statusCode}");
        }
        return Json::decode($response->content, false);
    }

    /**
     * @return array<string, int>
     */
    private function getMapTable(): array
    {
        $ret = [];
        foreach (SplapiMap::find()->all() as $a) {
            $ret[$a->name] = $a->map_id;
        }
        return $ret;
    }

    /**
     * @return array<string, int>
     */
    private function getRuleTable(GameMode $gameMode): array
    {
        $ret = [];
        foreach (SplapiRule::find()->all() as $a) {
            $ret[$a->name] = $a->rule_id;
        }
        return $ret;
    }
}
