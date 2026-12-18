<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use DateTimeImmutable;
use Override;
use Yii;
use app\actions\entire\festpower2\PowerDiffRow;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\db\Transaction;
use yii\web\ViewAction;

use function array_merge;
use function ceil;
use function floor;
use function implode;
use function sprintf;
use function vsprintf;

use const SORT_ASC;

final class Festpower2Action extends ViewAction
{
    public const string MISTAKE_BEGIN = '2018-05-19T04:00:00+00:00';
    public const string MISTAKE_END = '2018-05-20T14:00:00+00:00';

    #[Override]
    public function run(): string
    {
        return Yii::$app->db->transaction(
            fn (): string => $this->controller->render(
                'festpower2',
                array_merge(
                    [
                        'data' => $this->getData(),
                    ],
                    $this->getTotalCounts(),
                ),
            ),
            Transaction::REPEATABLE_READ,
        );
    }

    /**
     * @return array<int, PowerDiffRow>
     */
    public function getData(): array
    {
        $my = '{{battle2}}.[[my_team_estimate_fest_power]]';
        $his = '{{battle2}}.[[his_team_estimate_fest_power]]';
        $mistakeBegin = (int)floor(new DateTimeImmutable(static::MISTAKE_BEGIN)->getTimestamp() / 7200);
        $mistakeEnd = (int)ceil(new DateTimeImmutable(static::MISTAKE_END)->getTimestamp() / 7200);
        $diff = sprintf('ABS(%s - %s)', $my, $his);
        $query = new Query()
            ->select([
                'diff' => $diff,
                'battles' => 'COUNT(*)',
                'higher_wins' => sprintf('SUM(CASE %s END)', implode(' ', [
                    "WHEN {$my} < {$his} AND {{battle2}}.[[is_win]] = FALSE THEN 1",
                    "WHEN {$my} > {$his} AND {{battle2}}.[[is_win]] = TRUE THEN 1",
                    'ELSE 0',
                ])),
                'mistake_battles' => sprintf('SUM(CASE %s END)', implode(' ', [
                    vsprintf('WHEN {{battle2}}.[[period]] BETWEEN %d AND %d THEN 1', [
                        $mistakeBegin,
                        $mistakeEnd,
                    ]),
                    'ELSE 0',
                ])),
                'mistake_higher_wins' => sprintf('SUM(CASE %s END)', implode(' ', [
                    vsprintf('WHEN NOT({{battle2}}.[[period]] BETWEEN %d AND %d) THEN 0', [
                        $mistakeBegin,
                        $mistakeEnd,
                    ]),
                    "WHEN {$my} < {$his} AND {{battle2}}.[[is_win]] = FALSE THEN 1",
                    "WHEN {$my} > {$his} AND {{battle2}}.[[is_win]] = TRUE THEN 1",
                    'ELSE 0',
                ])),
            ])
            ->from('battle2')
            ->andWhere(['and',
                ['not', [$my => null]],
                ['not', [$his => null]],
                ['not', ['{{battle2}}.[[is_win]]' => null]],
                ['not', ['{{battle2}}.[[period]]' => null]],
            ])
            ->groupBy($diff)
            ->andHaving(['>=', 'COUNT(*)', 100])
            ->orderBy([$diff => SORT_ASC]);

        // Keep the rows up to the first gap in the differences
        $prev = -10;
        $results = [];
        foreach ($query->all() as $row) {
            $row = TypeHelper::array($row);
            $diff = TypeHelper::int($row['diff']);
            if ($diff !== $prev + 10) {
                continue;
            }
            $prev = $diff;
            $results[$diff] = new PowerDiffRow(
                diff: $diff,
                battles: TypeHelper::int($row['battles']),
                higher_wins: TypeHelper::int($row['higher_wins']),
                mistake_battles: TypeHelper::int($row['mistake_battles']),
                mistake_higher_wins: TypeHelper::int($row['mistake_higher_wins']),
            );
        }

        return $results;
    }

    /**
     * The statistics are kept as the database returns them (a numeric string or a float), so that the
     * view rounds them the same way
     *
     * @return array{totalBattles: int, totalMistakeBattles: int, ...<string, int|float|numeric-string|null>}
     */
    public function getTotalCounts(): array
    {
        $my = '{{battle2}}.[[my_team_estimate_fest_power]]';
        $his = '{{battle2}}.[[his_team_estimate_fest_power]]';
        $mistakeBegin = (int)floor(new DateTimeImmutable(static::MISTAKE_BEGIN)->getTimestamp() / 7200);
        $mistakeEnd = (int)ceil(new DateTimeImmutable(static::MISTAKE_END)->getTimestamp() / 7200);
        $diff = sprintf('ABS(%s - %s)', $my, $his);
        $diffMistake = sprintf('CASE %s END', implode(' ', [
            vsprintf('WHEN {{battle2}}.[[period]] BETWEEN %d AND %d THEN %s', [
                $mistakeBegin,
                $mistakeEnd,
                $diff,
            ]),
            'ELSE NULL',
        ]));
        $diffNormal = sprintf('CASE %s END', implode(' ', [
            vsprintf('WHEN NOT({{battle2}}.[[period]] BETWEEN %d AND %d) THEN %s', [
                $mistakeBegin,
                $mistakeEnd,
                $diff,
            ]),
            'ELSE NULL',
        ]));
        $query = new Query()
            ->select([
                'totalBattles' => 'COUNT(*)',
                'totalMistakeBattles' => sprintf('SUM(CASE %s END)', implode(' ', [
                    vsprintf('WHEN {{battle2}}.[[period]] BETWEEN %d AND %d THEN 1', [
                        $mistakeBegin,
                        $mistakeEnd,
                    ]),
                    'ELSE 0',
                ])),
                'avgAll' => "AVG({$diff})",
                'medianAll' => "PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY {$diff})",
                'q1All' => "PERCENTILE_CONT(0.25) WITHIN GROUP (ORDER BY {$diff})",
                'q3All' => "PERCENTILE_CONT(0.75) WITHIN GROUP (ORDER BY {$diff})",
                'stddevAll' => "STDDEV_SAMP({$diff})",
                'avgMistake' => "AVG({$diffMistake})",
                'medianMistake' => "PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY {$diffMistake})",
                'q1Mistake' => "PERCENTILE_CONT(0.25) WITHIN GROUP (ORDER BY {$diffMistake})",
                'q3Mistake' => "PERCENTILE_CONT(0.75) WITHIN GROUP (ORDER BY {$diffMistake})",
                'stddevMistake' => "STDDEV_SAMP({$diffMistake})",
                'avgNormal' => "AVG({$diffNormal})",
                'medianNormal' => "PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY {$diffNormal})",
                'q1Normal' => "PERCENTILE_CONT(0.25) WITHIN GROUP (ORDER BY {$diffNormal})",
                'q3Normal' => "PERCENTILE_CONT(0.75) WITHIN GROUP (ORDER BY {$diffNormal})",
                'stddevNormal' => "STDDEV_SAMP({$diffNormal})",
            ])
            ->from('battle2')
            ->andWhere(['and',
                ['not', [$my => null]],
                ['not', [$his => null]],
                ['not', ['{{battle2}}.[[is_win]]' => null]],
                ['not', ['{{battle2}}.[[period]]' => null]],
            ]);
        $row = TypeHelper::array($query->one());
        $results = [
            'totalBattles' => TypeHelper::int($row['totalBattles']),
            // SUM() of no rows is NULL
            'totalMistakeBattles' => TypeHelper::intOrNull($row['totalMistakeBattles']) ?? 0,
        ];
        foreach (['avg', 'median', 'q1', 'q3', 'stddev'] as $stat) {
            foreach (['All', 'Mistake', 'Normal'] as $period) {
                $results[$stat . $period] = TypeHelper::numericOrNull($row[$stat . $period]);
            }
        }

        return $results;
    }
}
