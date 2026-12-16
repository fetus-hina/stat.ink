<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DateTimeImmutable;
use DateTimeInterface;
use Override;
use RuntimeException;
use UnexpectedValueException;
use Yii;
use app\components\helpers\BattleHelper;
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

use function array_map;
use function array_values;
use function count;
use function intdiv;
use function printf;
use function sprintf;
use function usort;

final class SplapiController extends Controller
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
                static fn (Splatfest $fest): int => $fest->id,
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
        $currntPeriod = BattleHelper::calcPeriod(DateTimeHelper::requestTime());
        $futureOnly = ($latestPeriod >= $currntPeriod);
        $json = $this->parseSchedules(
            $this->queryJson(
                $futureOnly
                    ? 'https://splapi.fetus.jp/regular/next_all'
                    : 'https://splapi.fetus.jp/regular',
            ),
            $latestPeriod,
        );

        if ($json === []) {
            echo "no data updated.\n";
            return;
        }

        printf("count(new_data) = %d\n", count($json));

        echo "Converting to insert data...\n";
        $map = $this->getMapTable();
        $rule_id = TypeHelper::instanceOf(Rule::findOne(['key' => 'nawabari']), Rule::class)->id;
        $insert = [];
        foreach ($json as $item) {
            foreach ($item['maps'] as $mapName) {
                if (isset($map[$mapName])) {
                    $insert[] = [
                        $item['period'],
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
        $currntPeriod = BattleHelper::calcPeriod(DateTimeHelper::requestTime());
        $futureOnly = ($latestPeriod >= $currntPeriod);
        $json = $this->parseSchedules(
            $this->queryJson(
                $futureOnly
                    ? 'https://splapi.fetus.jp/gachi/next_all'
                    : 'https://splapi.fetus.jp/gachi',
            ),
            $latestPeriod,
        );

        if ($json === []) {
            echo "no data updated.\n";
            return;
        }

        printf("count(new_data) = %d\n", count($json));

        echo "Converting to insert data...\n";
        $map = $this->getMapTable();
        $rule = $this->getRuleTable();
        $insert = [];
        foreach ($json as $item) {
            $ruleName = $item['rule'] ?? '';
            if (!isset($rule[$ruleName])) {
                echo "Unknown rule name: {$ruleName}\n";
                continue;
            }
            foreach ($item['maps'] as $mapName) {
                if (isset($map[$mapName])) {
                    $insert[] = [
                        $item['period'],
                        $rule[$ruleName],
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

    /**
     * Returns the schedules after the latest period, in order of the period
     *
     * @return list<array{period: int, rule: string|null, maps: list<string>}>
     */
    private function parseSchedules(mixed $json, int $latestPeriod): array
    {
        $results = [];
        $items = TypeHelper::arrayOf(
            TypeHelper::instanceOf($json, stdClass::class)->result ?? null,
            stdClass::class,
        );
        foreach ($items as $item) {
            $period = BattleHelper::calcPeriod(self::parseTime($item->start)->getTimestamp());
            if ($period > $latestPeriod) {
                $results[] = [
                    'period' => $period,
                    'rule' => TypeHelper::stringOrNull($item->rule ?? null),
                    'maps' => array_values(array_map(TypeHelper::string(...), TypeHelper::array($item->maps))),
                ];
            }
        }

        usort($results, static fn (array $a, array $b): int => $a['period'] <=> $b['period']);
        return $results;
    }

    /**
     * Parses a time of splapi, throwing for a time that cannot be parsed
     */
    private static function parseTime(mixed $value): DateTimeImmutable
    {
        $time = TypeHelper::string($value);
        return DateTimeHelper::parse($time) ?? throw new UnexpectedValueException("Invalid time: {$time}");
    }

    private function getLatestPeriod(GameMode $gameMode): int
    {
        $o = PeriodMap::find()
            ->andWhere([
                'in',
                'rule_id',
                array_map(
                    static fn ($a): int => $a->id,
                    $gameMode->rules,
                ),
            ])
            ->orderBy('{{period_map}}.[[period]] DESC')
            ->limit(1)
            ->one();
        return $o !== null ? $o->period : 0;
    }

    private function mapUpdateSplatfest(): void
    {
        if (!$this->needUpdateSplatfest()) {
            return;
        }

        echo "splatfest...\n";

        $json = TypeHelper::instanceOf($this->queryJson('https://splapi.fetus.jp/fes'), stdClass::class);
        foreach (TypeHelper::arrayOf($json->result ?? null, stdClass::class) as $data) {
            $start_at = self::parseTime($data->start);
            $end_at = self::parseTime($data->end);
            $t = DateTimeHelper::fromTimestamp(intdiv($start_at->getTimestamp() + $end_at->getTimestamp(), 2))
                ->format(DateTimeInterface::ATOM);
            $fest = Splatfest::find()
                ->innerJoinWith('region', false)
                ->andWhere(['and',
                    ['{{region}}.[[key]]' => 'jp'],
                    ['<=', '{{splatfest}}.[[start_at]]', $t],
                    ['>', '{{splatfest}}.[[end_at]]', $t],
                ])
                ->one();
            if ($fest === null) {
                continue;
            }
            if ($fest->getSplatfestMaps()->count() > 0) {
                continue;
            }
            echo 'new data for [' . $fest->name . "]\n";
            if (($maps = SplapiMap::findAll(['name' => $data->maps])) === []) {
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
                    throw new RuntimeException('Save failed');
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
        $now = DateTimeHelper::isoUtcNow();
        $fest = Splatfest::find()
            ->innerJoinWith('region', false)
            ->andWhere(['and',
                ['{{region}}.[[key]]' => 'jp'],
                ['<=', '{{splatfest}}.[[start_at]]', $now],
                ['>', '{{splatfest}}.[[end_at]]', $now],
            ])
            ->one();
        if ($fest === null) {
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
            throw new RuntimeException("Request failed: url={$url}, msg={$e->getMessage()}", 0, $e);
        }
        if (!$response->isOk) {
            throw new RuntimeException("Request failed: url={$url}, code={$response->statusCode}");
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
    private function getRuleTable(): array
    {
        $ret = [];
        foreach (SplapiRule::find()->all() as $a) {
            $ret[$a->name] = $a->rule_id;
        }
        return $ret;
    }
}
