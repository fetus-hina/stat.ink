<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\actions\entire\users;

use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\StatEntireUser;
use yii\db\Query;

use function array_last;
use function array_map;
use function gmdate;
use function gmmktime;
use function implode;

trait Splatoon1
{
    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getPostStats(): array
    {
        $lastSummariedDate = null;
        if ($stats = $this->getPostStatsSummarized()) {
            $lastSummariedDate = array_last($stats)->date;
        } else {
            $stats = [];
        }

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
            $stats[] = (object)$row;
        }

        return array_map(
            fn ($a) => [
                'date' => $a->date,
                'battle' => $a->battle_count,
                'user' => $a->user_count,
            ],
            $stats,
        );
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
     * @return array<int, array<string, mixed>>
     */
    protected function getAgentStats(): array
    {
        $list = $this->queryAgentStats();
        $agents = $this->queryAgentDetails(array_map(
            fn ($a) => $a['agent_id'],
            $list,
        ));
        $t = DateTimeHelper::requestTime();
        foreach ($list as &$row) {
            $agent = @$agents[$row['agent_id']] ?: null;
            $row['agent_name'] = $agent->name ?? '';
            $row['agent_version'] = $agent->version ?? '';
            $row['agent_is_old'] = $agent->getIsOldIkalogAsAtTheTime($t) ?? false;
            $row['agent_prod_url'] = $agent->productUrl ?? '';
            $row['agent_rev_url'] = $agent->versionUrl ?? '';
            unset($row);
        }
        return $list;
    }

    /**
     * @return array<int, array<string, mixed>>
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
        return $query->createCommand()->queryAll();
    }
}
