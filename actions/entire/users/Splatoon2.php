<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\users;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use app\actions\entire\UsersAction;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\Battle2;
use app\models\StatEntireUser2;
use yii\db\Query;

use function array_last;
use function array_map;
use function array_values;
use function usort;
use function version_compare;

use const SORT_ASC;

/**
 * @phpstan-import-type AgentStats from UsersAction
 * @phpstan-import-type AgentVersionStats from UsersAction
 * @phpstan-import-type PostStats from UsersAction
 */
trait Splatoon2
{
    /**
     * @return list<PostStats>
     */
    protected function getPostStats2(): array
    {
        $stats = array_map(
            static fn (StatEntireUser2 $model): array => [
                'date' => $model->date,
                'battle' => $model->battle_count,
                'user' => $model->user_count,
            ],
            array_values($this->getPostStatsSummarized2()),
        );
        $lastSummariedDate = array_last($stats)['date'] ?? null;

        $query = new Query()
            ->select([
                'date' => '{{battle2}}.[[created_at]]::date',
                'battle_count' => 'COUNT({{battle2}}.*)',
                'user_count' => 'COUNT(DISTINCT {{battle2}}.[[user_id]])',
            ])
            ->from('battle2')
            ->groupBy('{{battle2}}.[[created_at]]::date')
            ->orderBy(['date' => SORT_ASC]);
        if ($lastSummariedDate !== null) {
            $query->andWhere(['>', '{{battle2}}.[[created_at]]', $lastSummariedDate . ' 23:59:59']);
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
     * @return StatEntireUser2[]
     */
    private function getPostStatsSummarized2(): array
    {
        return StatEntireUser2::find()
            ->orderBy(['date' => SORT_ASC])
            ->all();
    }

    /**
     * @return array{term: array{s: array<string, mixed>, e: array<string, mixed>}, agents: list<AgentStats>}
     */
    protected function getAgentStats2(): array
    {
        $endAt = new DateTimeImmutable()
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone))
            ->setTimestamp(DateTimeHelper::requestTime());
        $startAt = $endAt->sub(new DateInterval('PT24H'));
        $list = array_map(
            static fn (array $row): array => [
                'name' => TypeHelper::string($row['name']),
                'battles' => TypeHelper::int($row['battles']),
                'users' => TypeHelper::int($row['users']),
                'min_id' => TypeHelper::int($row['min_id']),
                'max_id' => TypeHelper::int($row['max_id']),
            ],
            Battle2::find()
                ->innerJoinWith(['agent'], false)
                ->where(['and',
                    ['>=', '{{battle2}}.[[created_at]]', $startAt->format(DateTime::ATOM)],
                    ['<', '{{battle2}}.[[created_at]]', $endAt->format(DateTime::ATOM)],
                ])
                ->select([
                    'name' => '{{agent}}.[[name]]',
                    'battles' => 'COUNT(*)',
                    'users' => 'COUNT(DISTINCT {{battle2}}.[[user_id]])',
                    'min_id' => 'MIN({{battle2}}.[[id]])',
                    'max_id' => 'MAX({{battle2}}.[[id]])',
                ])
                ->groupBy(['{{agent}}.[[name]]'])
                ->asArray()
                ->all(),
        );
        usort(
            $list,
            static fn (array $a, array $b): int => [$b['battles'], $b['users'], $b['min_id']]
                <=> [$a['battles'], $a['users'], $a['min_id']],
        );
        return [
            'term' => [
                's' => DateTimeFormatter::unixTimeToJsonArray($startAt->getTimestamp()),
                'e' => DateTimeFormatter::unixTimeToJsonArray($endAt->getTimestamp() - 1),
            ],
            'agents' => array_map(
                fn (array $row): array => [
                    'name' => $row['name'],
                    'battles' => $row['battles'],
                    'users' => $row['users'],
                    'versions' => $this->getAgentVersion2(
                        $row['name'],
                        $startAt,
                        $endAt,
                        $row['min_id'],
                        $row['max_id'],
                    ),
                ],
                $list,
            ),
        ];
    }

    /**
     * @return list<AgentVersionStats>
     */
    private function getAgentVersion2(
        string $name,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        int $minId,
        int $maxId,
    ): array {
        $versions = array_map(
            static fn (array $row): array => [
                'version' => TypeHelper::string($row['version']),
                'battles' => TypeHelper::int($row['battles']),
                'users' => TypeHelper::int($row['users']),
            ],
            Battle2::find()
                ->innerJoinWith(['agent'], false)
                ->where(['and',
                    ['{{agent}}.[[name]]' => $name],
                    ['between', '{{battle2}}.[[id]]', $minId, $maxId],
                    ['>=', '{{battle2}}.[[created_at]]', $startAt->format(DateTime::ATOM)],
                    ['<', '{{battle2}}.[[created_at]]', $endAt->format(DateTime::ATOM)],
                ])
                ->select([
                    'version' => 'MAX({{agent}}.[[version]])',
                    'battles' => 'COUNT(*)',
                    'users' => 'COUNT(DISTINCT {{battle2}}.[[user_id]])',
                ])
                ->groupBy(['{{battle2}}.[[agent_id]]'])
                ->asArray()
                ->all(),
        );
        usort($versions, static fn (array $a, array $b): int => version_compare($b['version'], $a['version']));
        return $versions;
    }
}
