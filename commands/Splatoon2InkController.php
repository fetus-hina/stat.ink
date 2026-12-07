<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Override;
use Throwable;
use Yii;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\TypeHelper;
use app\models\Map2;
use app\models\Rule2;
use app\models\SalmonMap2;
use app\models\SalmonSchedule2;
use app\models\SalmonWeapon2;
use app\models\Schedule2;
use app\models\ScheduleMap2;
use app\models\ScheduleMode2;
use app\models\Weapon2;
use stdClass;
use yii\console\Controller;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;
use yii\httpclient\Exception as HttpClientException;

use function array_filter;
use function array_map;
use function array_values;
use function count;
use function preg_match;
use function sprintf;
use function strtotime;
use function usort;

use const SORT_ASC;

final class Splatoon2InkController extends Controller
{
    #[Override]
    public $defaultAction = 'update';

    /**
     * @var array<string, int>|null splatoon2.ink's rule key => rule ID
     */
    private ?array $ruleIds = null;

    /**
     * @var array<int|string, int>|null SplatNet's stage ID => map ID
     */
    private ?array $mapIds = null;

    public function actionUpdate(): int
    {
        $status = 0;
        $status |= $this->actionUpdateSchedule();
        $status |= $this->actionUpdateCoopSchedule();
        return $status === 0 ? 0 : 1;
    }

    public function actionUpdateSchedule(): int
    {
        $json = $this->queryJson('https://splatoon2.ink/data/schedules.json');

        $transaction = Yii::$app->db->beginTransaction();
        try {
            foreach ((array)TypeHelper::instanceOf($json, stdClass::class) as $modeKey => $json_) {
                if (($mode = ScheduleMode2::findOne(['key' => $modeKey])) === null) {
                    $this->stderr("Unknown mode \"$modeKey\", skip...\n");
                    continue;
                }
                $this->stderr('Process ' . $mode->name . "...\n");
                $this->importSchedules($mode, TypeHelper::arrayOf($json_, stdClass::class));
            }
            $transaction->commit();
            return 0;
        } catch (Throwable $e) {
            echo $e->getMessage() . "\n";
            echo $e->getTraceAsString() . "\n";
            $transaction->rollBack();
            return 1;
        }
    }

    /**
     * @param stdClass[] $list
     */
    private function importSchedules(ScheduleMode2 $mode, array $list): void
    {
        usort($list, static fn (stdClass $a, stdClass $b): int => $a->start_time <=> $b->start_time);
        foreach ($list as $schedule) {
            $this->importSchedule($mode, $schedule);
        }
    }

    private function importSchedule(ScheduleMode2 $mode, stdClass $info): void
    {
        if ($this->ruleIds === null) {
            $tmpRules = ArrayHelper::map(Rule2::find()->all(), 'key', 'id');
            $this->ruleIds = [
                'turf_war' => $tmpRules['nawabari'],
                'splat_zones' => $tmpRules['area'],
                'tower_control' => $tmpRules['yagura'],
                'rainmaker' => $tmpRules['hoko'],
                'clam_blitz' => $tmpRules['asari'],
            ];
        }

        $rules = $this->ruleIds;
        $maps = $this->mapIds ??= ArrayHelper::map(
            Map2::find()
                ->andWhere(['not', ['splatnet' => null]])
                ->all(),
            'splatnet',
            'id',
        );

        $period = BattleHelper::calcPeriod2(TypeHelper::int($info->start_time));
        if (($schedule = Schedule2::findOne(['period' => $period, 'mode_id' => $mode->id])) === null) {
            $schedule = Yii::createObject([
                'class' => Schedule2::class,
                'period' => $period,
                'mode_id' => $mode->id,
            ]);
        }
        $ruleKey = TypeHelper::string(TypeHelper::instanceOf($info->rule, stdClass::class)->key);
        $schedule->rule_id = $rules[$ruleKey] ?? throw new Exception("Unknown rule: {$ruleKey}");
        if ($schedule->isNewRecord || $schedule->dirtyAttributes !== []) {
            if (!$schedule->save()) {
                $this->stderr('Schedule insert/update error at line ' . __LINE__ . "\n");
                throw new Exception();
            }
            echo 'Created or updated schedule ' . Json::encode($schedule) . "\n";
        }

        $exists = $schedule->getScheduleMaps()->count();
        $stages = TypeHelper::arrayOf(
            array_filter([
                $info->stage_a ?? null,
                $info->stage_b ?? null,
                $info->stage_c ?? null,
            ], static fn (mixed $v): bool => !TypeHelper::isBlank($v)),
            stdClass::class,
        );

        // The map IDs of the stages; null for an unknown stage
        $mapIds = array_map(
            static fn (stdClass $stage): ?int => $maps[TypeHelper::int($stage->id)] ?? null,
            $stages,
        );

        if ((int)$exists === count($stages)) {
            $matches = $schedule->getScheduleMaps()
                ->andWhere(['in', 'map_id', array_map(
                    static fn (?int $mapId): int => $mapId ?? -1,
                    $mapIds,
                ),
                ])
                ->count();
            if ((int)$exists === (int)$matches) {
                $this->stderr('Nothing changed. ' . Json::encode($schedule) . "\n");
                return;
            }
        }

        $this->stderr('Something changed (or new schedule) ' . Json::encode($schedule) . "\n");
        ScheduleMap2::deleteAll(['schedule_id' => $schedule->id]);
        foreach ($mapIds as $mapId) {
            if ($mapId === null) {
                continue;
            }

            $stage = Yii::createObject([
                'class' => ScheduleMap2::class,
                'schedule_id' => $schedule->id,
                'map_id' => $mapId,
            ]);

            if (!$stage->save()) {
                $this->stderr('Could not insert to schedule_map2. ' . Json::encode($stage) . "\n");
                throw new Exception();
            }
        }

        $this->stderr("  => updated\n");
    }

    public function actionUpdateCoopSchedule(): int
    {
        $json = $this->queryJson('https://splatoon2.ink/data/coop-schedules.json');

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $details = TypeHelper::instanceOf($json, stdClass::class)->details ?? null;
            if ($this->importCoopSchedules(TypeHelper::arrayOf($details, stdClass::class))) {
                $transaction->commit();
                return 0;
            }
        } catch (Throwable $e) {
            echo $e->getMessage() . "\n";
            echo $e->getTraceAsString() . "\n";
        }
        $transaction->rollBack();
        return 1;
    }

    /**
     * @param stdClass[] $list
     */
    private function importCoopSchedules(array $list): bool
    {
        usort($list, static fn (stdClass $a, stdClass $b): int => $a->start_time <=> $b->start_time);
        $ret = true;
        foreach ($list as $schedule) {
            $ret = $this->importCoopSchedule($schedule) && $ret;
        }
        return $ret;
    }

    private function importCoopSchedule(stdClass $json): bool
    {
        $startTime = $this->dateTimeFromTimestamp(TypeHelper::int($json->start_time));
        $endTime = $this->dateTimeFromTimestamp(TypeHelper::int($json->end_time));

        echo 'Schedule: ' . $startTime->format(DateTime::ATOM) . ' - ' . $endTime->format(DateTime::ATOM) . "\n";

        // 期間の重なるスケジュールを全件取得
        $schedules = SalmonSchedule2::find()
            ->andWhere(['and',
                ['<=', 'start_at', $endTime->format(DateTime::ATOM)],
                ['>=', 'end_at', $startTime->format(DateTime::ATOM)],
            ])
            ->all();
        $schedule = null; // 開始・終了が一致するスケジュール
        if ($schedules !== []) {
            foreach ($schedules as $_) {
                if (
                    strtotime($_->start_at) === $startTime->getTimestamp() &&
                    strtotime($_->end_at) === $endTime->getTimestamp()
                ) {
                    $schedule = $_;
                    echo 'Found same term schedule data, id = ' . $_->id . "\n";
                } else {
                    // 開始・終了は一致しないが期間が重複しているのはおかしなデータ
                    echo 'Found invalid term schedule data, id = ' . $_->id . "\n";
                    if ($_->delete() === false) {
                        echo "Could not delete the data.\n";
                        return false;
                    }
                }
            }
        }

        if ($schedule === null) {
            $schedule = Yii::createObject([
                'class' => SalmonSchedule2::class,
                'start_at' => $startTime->format(DateTime::ATOM),
                'end_at' => $endTime->format(DateTime::ATOM),
            ]);
        }

        $stage = $json->stage ?? null;
        $stageName = $stage instanceof stdClass ? TypeHelper::stringOrNull($stage->name ?? null) : null;
        $map = SalmonMap2::findOne(['name' => $stageName ?? '?']);
        if ($map === null) {
            echo 'Unknown stage: ' . ($stageName ?? '??') . "\n";
            return false;
        }

        if ($schedule->map_id !== $map->id) {
            $schedule->map_id = $map->id;
            if (!$schedule->save()) {
                echo "Could not create/update schedule\n";
                return false;
            }
            echo "Schedule created.\n";
        }

        $jsonWeapons = array_values(array_filter(
            array_map(
                static function (mixed $weapon): ?int {
                    $id = $weapon instanceof stdClass
                        ? TypeHelper::stringOrNull($weapon->id ?? null)
                        : null;
                    return $id !== null && preg_match('/^\d+$/', $id) === 1
                        ? (int)$id
                        : null;
                },
                TypeHelper::array($json->weapons),
            ),
            static fn (?int $id): bool => $id !== null,
        ));

        $currentWeapons = array_map(
            static fn (SalmonWeapon2 $weapon): ?int => $weapon->weapon?->splatnet,
            SalmonWeapon2::find()
                ->with('weapon')
                ->andWhere(['schedule_id' => $schedule->id])
                ->orderBy(['id' => SORT_ASC])
                ->all(),
        );

        if ($jsonWeapons === $currentWeapons) {
            echo "Weapon data is up to date.\n";
            return true;
        }

        echo "Create weapons data\n";
        SalmonWeapon2::deleteAll(['schedule_id' => $schedule->id]);

        foreach ($jsonWeapons as $weaponId) {
            $weapon = Weapon2::findOne(['splatnet' => $weaponId]);
            if ($weapon === null) {
                echo "Weapon not found (splatnet id = {$weaponId})\n";
                return false;
            }

            echo "  {$weaponId} => {$weapon->id} ({$weapon->key})\n";

            $model = Yii::createObject([
                'class' => SalmonWeapon2::class,
                'schedule_id' => $schedule->id,
                'weapon_id' => $weapon->id,
            ]);
            if (!$model->save()) {
                echo "  failed to save!\n";
                return false;
            }
        }
        echo "Updated.\n";

        return true;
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

    private function dateTimeFromTimestamp(int $timestamp): DateTimeImmutable
    {
        return new DateTimeImmutable()
            ->setTimestamp($timestamp)
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
    }
}
