<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\users;

use app\actions\entire\UsersAction;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\StatEntireUser;
use yii\db\Query;

use function array_last;
use function array_map;
use function array_values;
use function gmdate;
use function gmmktime;
use function implode;

/**
 * @phpstan-import-type PostStats from UsersAction
 */
trait Splatoon1
{
    /**
     * @return list<PostStats>
     */
    protected function getPostStats(): array
    {
        $stats = array_values(
            array_map(
                static fn (StatEntireUser $model): array => [
                    'date' => $model->date,
                    'battle' => $model->battle_count,
                    'user' => $model->user_count,
                ],
                $this->getPostStatsSummarized(),
            ),
        );
        $lastSummariedDate = array_last($stats)['date'] ?? null;

        $query = new Query()
            ->select([
                'date' => '{{battle}}.[[at]]::date',
                'battle_count' => 'COUNT({{battle}}.*)',
                'user_count' => 'COUNT(DISTINCT {{battle}}.[[user_id]])',
            ])
            ->from('battle')
            ->groupBy('{{battle}}.[[at]]::date')
            ->orderBy('{{battle}}.[[at]]::date ASC');
        if ($lastSummariedDate !== null) {
            $query->andWhere(['>', '{{battle}}.[[at]]', $lastSummariedDate . ' 23:59:59']);
        }

        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $stats[] = [
                'date' => TypeHelper::string($row['date']),
                'battle' => TypeHelper::int($row['battle_count']),
                'user' => TypeHelper::int($row['user_count']),
            ];
        }

        return $stats;
    }

    /**
     * @return StatEntireUser[]
     */
    private function getPostStatsSummarized(): array
    {
        return StatEntireUser::find()
            ->orderBy('{{stat_entire_user}}.[[date]] ASC')
            ->all();
    }

    /**
     * @return list<AgentStatsRow>
     */
    protected function getAgentStats(): array
    {
        $list = $this->queryAgentStats();
        $agents = $this->queryAgentDetails(array_map(
            static fn (array $row): int => $row['agent_id'],
            $list,
        ));
        $t = DateTimeHelper::requestTime();
        return array_map(
            static function (array $row) use ($agents, $t): AgentStatsRow {
                $agent = $agents[$row['agent_id']] ?? null;
                return new AgentStatsRow(
                    agent_id: $row['agent_id'],
                    battle: $row['battle'],
                    user: $row['user'],
                    agent_name: $agent->name ?? '',
                    agent_version: $agent->version ?? '',
                    agent_is_old: $agent?->getIsOldIkalogAsAtTheTime($t) ?? false,
                    agent_prod_url: $agent->productUrl ?? '',
                    agent_rev_url: $agent->versionUrl ?? '',
                );
            },
            $list,
        );
    }

    /**
     * @return list<array{agent_id: int, battle: int, user: int}>
     */
    private function queryAgentStats(): array
    {
        $t2 = DateTimeHelper::requestTime();
        $t1 = TypeHelper::int(gmmktime(
            (int)gmdate('H', $t2),
            (int)gmdate('i', $t2),
            (int)gmdate('s', $t2) + 1,
            (int)gmdate('n', $t2),
            (int)gmdate('j', $t2) - 1,
            (int)gmdate('Y', $t2),
        ));
        $query = new Query()
            ->select([
                'agent_id',
                'battle' => 'COUNT(*)',
                'user' => 'COUNT(DISTINCT {{battle}}.[[user_id]])',
            ])
            ->from('battle')
            ->innerJoin('agent', '{{battle}}.[[agent_id]] = {{agent}}.[[id]]')
            ->andWhere(['between', '{{battle}}.[[at]]',
                gmdate('Y-m-d\TH:i:sP', $t1),
                gmdate('Y-m-d\TH:i:sP', $t2),
            ])
            ->groupBy('{{battle}}.[[agent_id]]')
            ->orderBy(implode(', ', [
                '[[battle]] DESC',
                '[[user]] DESC',
                '[[agent_id]] DESC',
            ]));
        $results = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $results[] = [
                'agent_id' => TypeHelper::int($row['agent_id']),
                'battle' => TypeHelper::int($row['battle']),
                'user' => TypeHelper::int($row['user']),
            ];
        }

        return $results;
    }
}
