<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\actions\stage;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\actions\stage\month\MapCount;
use app\actions\stage\month\RuleMaps;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Resource;
use app\components\helpers\TypeHelper;
use app\models\GameMode;
use app\models\Map;
use app\models\PeriodMap;
use app\models\Rule;
use yii\db\Query;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function array_values;
use function date;
use function is_string;
use function mktime;
use function preg_match;
use function strnatcasecmp;
use function usort;

/**
 * @property-read string|null $nextMonthUrl
 * @property-read string|null $prevMonthUrl
 */
final class MonthAction extends BaseAction
{
    public int $year;
    public int $month;
    public int $periodS;
    public int $periodE;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->prepare();
    }

    private function prepare(): void
    {
        // {{{
        $req = Yii::$app->request;

        $year = $req->get('year');
        $month = $req->get('month');
        if (
            !is_string($year) ||
                !is_string($month) ||
                !preg_match('/^\d+$/', $year) ||
                !preg_match('/^\d+$/', $month) ||
                !self::isValidMonth((int)$year, (int)$month)
        ) {
            self::http404();
        }

        $this->year = (int)$year;
        $this->month = (int)$month;

        [$this->periodS, $this->periodE] = self::periodRange($this->year, $this->month);
        // }}}
    }

    #[Override]
    public function run(): string
    {
        return $this->controller->render('month', [
            'rules' => $this->buildData(),
            'prevUrl' => $this->prevMonthUrl,
            'nextUrl' => $this->nextMonthUrl,
            'month' => new DateTimeImmutable()
                            ->setTimezone(new DateTimeZone(Yii::$app->timeZone))
                            ->setDate($this->year, $this->month, 1)
                            ->setTime(0, 0, 0),
        ]);
    }

    /**
     * @return list<RuleMaps>
     */
    public function buildData(): array
    {
        $raiiTimeZone = self::setTimeZoneToFavorable();
        try {
            $maps = $this->getMaps();
            $counts = $this->getCountData();
            return array_map(
                static function (Rule $rule) use ($maps, $counts): RuleMaps {
                    $list = array_map(
                        static fn (Map $map): MapCount => new MapCount($map, $counts[$rule->id][$map->id] ?? 0),
                        array_values($maps),
                    );
                    usort(
                        $list,
                        static fn (MapCount $a, MapCount $b): int => $b->count <=> $a->count
                            ?: strnatcasecmp(
                                Yii::t('app-map', $a->map->name),
                                Yii::t('app-map', $b->map->name),
                            ),
                    );
                    return new RuleMaps($rule, $list);
                },
                $this->getRules(),
            );
        } finally {
            unset($raiiTimeZone);
        }
    }

    /**
     * @return array<int, Map>
     */
    public function getMaps(): array
    {
        // {{{
        $q = Map::find()
            ->andWhere(['<=', 'release_at', date(
                'Y-m-d\TH:i:sP',
                BattleHelper::periodToRange($this->periodE)[1],
            ),
            ]);
        $ret = [];
        foreach ($q->all() as $_) {
            $ret[$_->id] = $_;
        }
        return $ret;
        // }}}
    }

    /**
     * @return list<Rule>
     */
    public function getRules(): array
    {
        // {{{
        $ret = [];
        foreach (GameMode::find()->orderBy('id ASC')->all() as $mode) {
            $tmp = $mode->rules;
            usort($tmp, static fn ($a, $b) => strnatcasecmp(
                Yii::t('app-rule', $a->name),
                Yii::t('app-rule', $b->name),
            ));
            foreach ($tmp as $o) {
                $ret[] = $o;
            }
        }
        return $ret;
        // }}}
    }

    /**
     * @return array<int, array<int, int>> The counts indexed by the rule ID and the stage ID
     */
    public function getCountData(): array
    {
        // {{{
        $query = new Query()
            ->select([
                'rule_id' => '{{period_map}}.[[rule_id]]',
                'map_id' => '{{period_map}}.[[map_id]]',
                'count' => 'COUNT(*)',
            ])
            ->from('period_map')
            ->where(['between', '{{period_map}}.[[period]]', $this->periodS, $this->periodE])
            ->groupBy(['{{period_map}}.[[rule_id]]', '{{period_map}}.[[map_id]]']);
        $ret = [];
        foreach ($query->all() as $row) {
            $row = TypeHelper::array($row);
            $ret[TypeHelper::int($row['rule_id'])][TypeHelper::int($row['map_id'])] = TypeHelper::int($row['count']);
        }
        return $ret;
        // }}}
    }

    public function getPrevMonthUrl(): ?string
    {
        return $this->getRelativeMonthUrl(-1);
    }

    public function getNextMonthUrl(): ?string
    {
        return $this->getRelativeMonthUrl(1);
    }

    public function getRelativeMonthUrl(int $rel): ?string
    {
        // {{{
        $t = TypeHelper::int(mktime(0, 0, 0, $this->month + $rel, 1, $this->year));
        $y = (int)date('Y', $t);
        $m = (int)date('n', $t);
        return self::isValidMonth($y, $m)
            ? Url::to(['stage/month', 'year' => $y, 'month' => $m])
            : null;
        // }}}
    }

    /**
     * Returns the first and the last periods of the month in UTC+6, the time zone that the page counts in
     *
     * @return array{int, int}
     */
    public static function periodRange(int $year, int $month): array
    {
        $first = new DateTimeImmutable()
            ->setTimezone(new DateTimeZone('Etc/GMT-6'))
            ->setTime(0, 0, 0)
            ->setDate($year, $month, 1);
        return [
            BattleHelper::calcPeriod($first->getTimestamp()),
            BattleHelper::calcPeriod(
                $first
                    ->add(new DateInterval('P1M')) // + 1 month
                    ->sub(new DateInterval('PT1S')) // - 1 second
                    ->getTimestamp(),
            ),
        ];
    }

    private static function hasStageData(int $periodS, int $periodE): bool
    {
        // {{{
        return !!PeriodMap::find()
            ->select(['id' => '{{period_map}}.[[id]]'])
            ->andWhere(['between', '{{period_map}}.[[period]]', $periodS, $periodE])
            ->asArray()
            ->one();
        // }}}
    }

    private static function http404(): never
    {
        throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
    }

    private static function isValidMonth(int $year, int $month): bool
    {
        // {{{
        $now = DateTimeHelper::requestTime();

        if (
            $year < 2015 ||
                $year > date('Y', $now) ||
                $month < 1 ||
                $month > 12
        ) {
            return false;
        }

        // 今年なら今月以前のはず
        if (
            $year === (int)date('Y', $now) &&
            $month > (int)date('n', $now)
        ) {
            return false;
        }

        // データ持ってないかも (集計と同じ範囲で調べる)
        [$periodS, $periodE] = self::periodRange($year, $month);
        return self::hasStageData($periodS, $periodE);
        // }}}
    }

    /**
     * 集計のために都合のいいタイムゾーンに一時的に変更する
     * 戻り値が解放される時に自動的に元に戻る(RAII)
     *
     * @return Resource<string>
     */
    private static function setTimeZoneToFavorable(): Resource
    {
        $updateTZ = static function (string $timezone): void {
            Yii::$app->timeZone = $timezone;
            Yii::$app->db->createCommand(
                // そのまま bind しようとすると、
                //      SQLSTATE[42601]: Syntax error: 7 ERROR: syntax error at or near "$1"
                //      LINE 1: SET timezone TO $1
                // とかなるので一回エミュレートして埋め込む必要がある
                Yii::$app->db
                    ->createCommand('SET timezone TO :timezone')
                    ->bindValue(':timezone', $timezone)
                    ->rawSql,
            )->execute();
        };

        $raiiOldTimeZone = new Resource(Yii::$app->timeZone, $updateTZ);
        $updateTZ('Etc/GMT-6');
        return $raiiOldTimeZone;
    }
}
