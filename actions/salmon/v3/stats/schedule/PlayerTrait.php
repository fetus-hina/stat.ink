<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use app\components\helpers\TypeHelper;
use app\models\SalmonSchedule3;
use app\models\User;
use yii\db\Connection;
use yii\db\Query;

use function implode;
use function sprintf;

use const SORT_ASC;
use const SORT_DESC;

trait PlayerTrait
{
    /**
     * @return PlayerStats[]
     */
    private function getPlayerStats(Connection $db, User $user, ?SalmonSchedule3 $schedule): array
    {
        $waves = $schedule?->is_eggstra_work === true ? 5 : 3;
        $rows = new Query()
            ->select([
                'name' => '{{%salmon_player3}}.[[name]]',
                'number' => '{{%salmon_player3}}.[[number]]',
                'jobs' => 'COUNT(*)',
                'cleared' => sprintf(
                    'SUM(CASE %s END)',
                    implode(' ', [
                        "WHEN {{%salmon3}}.[[clear_waves]] >= {$waves} THEN 1",
                        'ELSE 0',
                    ]),
                ),
                'waves' => sprintf(
                    'SUM(CASE %s END)',
                    implode(' ', [
                        "WHEN {{%salmon3}}.[[clear_waves]] >= {$waves} THEN {$waves}",
                        'ELSE {{%salmon3}}.[[clear_waves]]',
                    ]),
                ),
                'max_danger_rate' => 'MAX({{%salmon3}}.[[danger_rate]])',
                'clear_danger_rate' => sprintf(
                    'MAX(CASE %s END)',
                    implode(' ', [
                        "WHEN {{%salmon3}}.[[clear_waves]] >= {$waves} THEN {{%salmon3}}.[[danger_rate]]",
                        'ELSE NULL',
                    ]),
                ),
                'total_golden_result' => 'SUM({{%salmon3}}.[[golden_eggs]])',
                'avg_golden_result' => 'AVG({{%salmon3}}.[[golden_eggs]])',
                'max_golden_result' => 'MAX({{%salmon3}}.[[golden_eggs]])',
                'total_golden' => 'SUM({{%salmon_player3}}.[[golden_eggs]])',
                'avg_golden' => 'AVG({{%salmon_player3}}.[[golden_eggs]])',
                'max_golden' => 'MAX({{%salmon_player3}}.[[golden_eggs]])',
                'total_rescue' => 'SUM({{%salmon_player3}}.[[rescue]])',
                'avg_rescue' => 'AVG({{%salmon_player3}}.[[rescue]])',
                'total_rescued' => 'SUM({{%salmon_player3}}.[[rescued]])',
                'avg_rescued' => 'AVG({{%salmon_player3}}.[[rescued]])',
                'total_boss' => 'SUM({{%salmon_player3}}.[[defeat_boss]])',
                'avg_boss' => 'AVG({{%salmon_player3}}.[[defeat_boss]])',
            ])
            ->from('{{%salmon3}}')
            ->innerJoin(
                '{{%salmon_player3}}',
                implode(' AND ', [
                    '{{%salmon3}}.[[id]] = {{%salmon_player3}}.[[salmon_id]]',
                    '{{%salmon_player3}}.[[is_me]] = FALSE',
                ]),
            )
            ->andWhere(['and',
                [
                    '{{%salmon3}}.[[is_deleted]]' => false,
                    '{{%salmon3}}.[[is_private]]' => false,
                    '{{%salmon3}}.[[user_id]]' => $user->id,
                ],
                $schedule !== null
                    ? ['{{%salmon3}}.[[schedule_id]]' => $schedule->id]
                    : ['{{%salmon3}}.[[is_eggstra_work]]' => false],
                ['not', ['{{%salmon_player3}}.[[name]]' => null]],
                ['not', ['{{%salmon_player3}}.[[number]]' => null]],
            ])
            ->groupBy([
                '{{%salmon_player3}}.[[name]]',
                '{{%salmon_player3}}.[[number]]',
            ])
            ->orderBy([
                'jobs' => SORT_DESC,
                'waves' => SORT_DESC,
                'clear_danger_rate' => SORT_DESC,
                'max_danger_rate' => SORT_DESC,
                'name' => SORT_ASC,
                'number' => SORT_ASC,
            ])
            ->limit(200)
            ->all($db);

        $results = [];
        foreach ($rows as $row) {
            $results[] = self::toPlayerStats($row);
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $row
     * @return PlayerStats
     */
    private static function toPlayerStats(array $row): array
    {
        return [
            'name' => TypeHelper::string($row['name']),
            'number' => TypeHelper::string($row['number']),
            'jobs' => TypeHelper::int($row['jobs']),
            'cleared' => TypeHelper::int($row['cleared']),
            // The sum is null when no wave is known; the view divides it, where null counted as 0
            'waves' => (int)TypeHelper::numericOrNull($row['waves']),
            'max_danger_rate' => TypeHelper::numericOrNull($row['max_danger_rate']),
            'clear_danger_rate' => TypeHelper::numericOrNull($row['clear_danger_rate']),
            'total_golden_result' => TypeHelper::intOrNull($row['total_golden_result']),
            'avg_golden_result' => TypeHelper::numericOrNull($row['avg_golden_result']),
            'max_golden_result' => TypeHelper::numericOrNull($row['max_golden_result']),
            'total_golden' => TypeHelper::intOrNull($row['total_golden']),
            'avg_golden' => TypeHelper::numericOrNull($row['avg_golden']),
            'max_golden' => TypeHelper::intOrNull($row['max_golden']),
            'total_rescue' => TypeHelper::intOrNull($row['total_rescue']),
            'avg_rescue' => TypeHelper::numericOrNull($row['avg_rescue']),
            'total_rescued' => TypeHelper::intOrNull($row['total_rescued']),
            'avg_rescued' => TypeHelper::numericOrNull($row['avg_rescued']),
            'total_boss' => TypeHelper::intOrNull($row['total_boss']),
            'avg_boss' => TypeHelper::numericOrNull($row['avg_boss']),
        ];
    }
}
