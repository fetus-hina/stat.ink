<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use RuntimeException;
use UnexpectedValueException;
use Yii;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\TypeHelper;
use app\models\Map2;
use app\models\Rule2;
use app\models\Schedule2;
use app\models\ScheduleMap2;
use app\models\ScheduleMode2;
use stdClass;
use yii\console\Controller;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;
use yii\httpclient\Exception as HttpClientException;

use function array_map;
use function count;
use function sprintf;
use function usort;

final class Splapi2Controller extends Controller
{
    /**
     * @var array<string, int>|null [ 'nawabari' => 1 ]
     */
    private ?array $ruleIds = null;

    /**
     * @var array<string, int>|null [ 'battera' => 1 ]
     */
    private ?array $mapIds = null;

    public function actionUpdate(): int
    {
        $json = $this->queryJson('https://splapi2.stat.ink/schedule');
        Yii::$app->db->transaction(function () use ($json): void {
            foreach ((array)TypeHelper::instanceOf($json, stdClass::class) as $modeKey => $json_) {
                if (($mode = ScheduleMode2::findOne(['key' => $modeKey])) === null) {
                    $this->stderr("Unknown mode \"$modeKey\", skip...\n");
                    continue;
                }
                $this->stderr('Process ' . $mode->name . "...\n");
                $this->importSchedules($mode, TypeHelper::arrayOf($json_, stdClass::class));
            }
        });
        return 0;
    }

    /**
     * @param stdClass[] $list
     */
    private function importSchedules(ScheduleMode2 $mode, array $list): void
    {
        usort($list, static fn (stdClass $a, stdClass $b): int => self::startTime($a) <=> self::startTime($b));
        foreach ($list as $schedule) {
            $this->importSchedule($mode, $schedule);
        }
    }

    private function importSchedule(ScheduleMode2 $mode, stdClass $info): void
    {
        $rules = $this->ruleIds ??= ArrayHelper::map(Rule2::find()->all(), 'key', 'id');
        $maps = $this->mapIds ??= ArrayHelper::map(Map2::find()->all(), 'key', 'id');
        $period = BattleHelper::calcPeriod2(self::startTime($info));
        if (($schedule = Schedule2::findOne(['period' => $period, 'mode_id' => $mode->id])) === null) {
            $schedule = Yii::createObject([
                'class' => Schedule2::class,
                'period' => $period,
                'mode_id' => $mode->id,
            ]);
        }
        $ruleKey = TypeHelper::string(TypeHelper::instanceOf($info->mode, stdClass::class)->key);
        $schedule->rule_id = $rules[$ruleKey] ?? throw new UnexpectedValueException("Unknown rule: {$ruleKey}");
        if ($schedule->isNewRecord || $schedule->dirtyAttributes !== []) {
            if (!$schedule->save()) {
                $this->stderr('Schedule insert/update error at line ' . __LINE__ . "\n");
                throw new RuntimeException('Could not save the schedule');
            }
            echo 'Created or updated schedule ' . Json::encode($schedule) . "\n";
        }

        $mapIds = array_map(
            static function (stdClass $stage) use ($maps): int {
                $key = TypeHelper::string($stage->key);
                return $maps[$key] ?? throw new UnexpectedValueException("Unknown stage: {$key}");
            },
            TypeHelper::arrayOf($info->stages, stdClass::class),
        );

        $exists = $schedule->getScheduleMaps()->count();
        if ((int)$exists === count($mapIds)) {
            $matches = $schedule->getScheduleMaps()
                ->andWhere(['in', 'map_id', $mapIds])
                ->count();
            if ((int)$exists === (int)$matches) {
                $this->stderr('Nothing changed. ' . Json::encode($schedule) . "\n");
                return;
            }
        }
        $this->stderr('Something changed (or new schedule) ' . Json::encode($schedule) . "\n");
        ScheduleMap2::deleteAll(['schedule_id' => $schedule->id]);
        foreach ($mapIds as $mapId) {
            $stage = Yii::createObject([
                'class' => ScheduleMap2::class,
                'schedule_id' => $schedule->id,
                'map_id' => $mapId,
            ]);
            if (!$stage->save()) {
                $this->stderr('Could not insert to schedule_map2. ' . Json::encode($stage) . "\n");
                throw new RuntimeException('Could not save the stage of the schedule');
            }
        }
        $this->stderr("  => updated\n");
    }

    private static function startTime(stdClass $info): int
    {
        return TypeHelper::int(TypeHelper::instanceOf($info->start, stdClass::class)->unixtime);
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
}
