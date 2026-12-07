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
use NoDiscard;
use Yii;
use app\actions\entire\UsersAction;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Resource;
use app\components\helpers\TypeHelper;
use app\models\Battle3;
use app\models\StatEntireUser3;
use yii\db\Connection;
use yii\db\Query;
use yii\db\Transaction;

use function array_last;
use function array_map;
use function array_values;
use function sprintf;
use function usort;
use function version_compare;

use const SORT_ASC;

/**
 * @phpstan-import-type AgentStats from UsersAction
 * @phpstan-import-type AgentVersionStats from UsersAction
 * @phpstan-import-type PostStats from UsersAction
 */
trait Splatoon3
{
    /**
     * @return list<PostStats>
     */
    protected function getPostStats3(): array
    {
        return Yii::$app->db->transaction(
            function (Connection $db): array {
                $db->createCommand("SET LOCAL TIMEZONE TO 'Etc/UTC'")->execute();

                $stats = array_map(
                    static fn (StatEntireUser3 $model): array => [
                        'date' => $model->date,
                        'battle' => $model->battles,
                        'user' => $model->users,
                    ],
                    array_values($this->getPostStatsSummarized3($db)),
                );
                $lastSummariedDate = array_last($stats)['date'] ?? null;

                $query = new Query()
                    ->select([
                        'date' => '{{%battle3}}.[[created_at]]::date',
                        'battles' => 'COUNT({{%battle3}}.*)',
                        'users' => 'COUNT(DISTINCT {{%battle3}}.[[user_id]])',
                    ])
                    ->from('{{%battle3}}')
                    ->andWhere(['{{%battle3}}.[[is_deleted]]' => false])
                    ->groupBy('{{%battle3}}.[[created_at]]::date')
                    ->orderBy(['date' => SORT_ASC]);

                if ($lastSummariedDate !== null) {
                    // The summary has every day up to $lastSummariedDate, so start on the next day
                    $query->andWhere([
                        '>=',
                        '{{%battle3}}.[[created_at]]',
                        new DateTimeImmutable($lastSummariedDate . 'T00:00:00+00:00')
                            ->add(new DateInterval('P1D'))
                            ->format(DateTime::ATOM),
                    ]);
                }

                foreach ($query->all($db) as $row) {
                    $row = TypeHelper::array($row);
                    $stats[] = [
                        'date' => TypeHelper::string($row['date']),
                        'battle' => TypeHelper::int($row['battles']),
                        'user' => TypeHelper::int($row['users']),
                    ];
                }

                return $stats;
            },
            Transaction::REPEATABLE_READ,
        );
    }

    /**
     * @return StatEntireUser3[]
     */
    private function getPostStatsSummarized3(Connection $db): array
    {
        return StatEntireUser3::find()
            ->orderBy(['date' => SORT_ASC])
            ->all($db);
    }

    /**
     * @return array{term: array{s: array<string, mixed>, e: array<string, mixed>}, agents: list<AgentStats>}
     */
    protected function getAgentStats3(): array
    {
        $tz = $this->utc3();
        try {
            $endAt = new DateTimeImmutable()
                ->setTimezone(new DateTimeZone('Etc/UTC'))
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
                Battle3::find()
                    ->innerJoinWith(['agent'], false)
                    ->where(['and',
                        ['{{%battle3}}.[[is_deleted]]' => false],
                        ['>=', '{{%battle3}}.[[created_at]]', $startAt->format(DateTime::ATOM)],
                        ['<', '{{%battle3}}.[[created_at]]', $endAt->format(DateTime::ATOM)],
                    ])
                    ->select([
                        'name' => '{{agent}}.[[name]]',
                        'battles' => 'COUNT(*)',
                        'users' => 'COUNT(DISTINCT {{%battle3}}.[[user_id]])',
                        'min_id' => 'MIN({{%battle3}}.[[id]])',
                        'max_id' => 'MAX({{%battle3}}.[[id]])',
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
                        'versions' => $this->getAgentVersion3(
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
        } finally {
            unset($tz);
        }
    }

    /**
     * @return list<AgentVersionStats>
     */
    private function getAgentVersion3(
        string $name,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        int $minId,
        int $maxId,
    ): array {
        $tz = $this->utc3();
        try {
            $versions = array_map(
                static fn (array $row): array => [
                    'version' => TypeHelper::string($row['version']),
                    'battles' => TypeHelper::int($row['battles']),
                    'users' => TypeHelper::int($row['users']),
                ],
                Battle3::find()
                    ->innerJoinWith(['agent'], false)
                    ->where(['and',
                        [
                            '{{agent}}.[[name]]' => $name,
                            '{{%battle3}}.[[is_deleted]]' => false,
                        ],
                        ['between', '{{%battle3}}.[[id]]', $minId, $maxId],
                        ['>=', '{{%battle3}}.[[created_at]]', $startAt->format(DateTime::ATOM)],
                        ['<', '{{%battle3}}.[[created_at]]', $endAt->format(DateTime::ATOM)],
                    ])
                    ->select([
                        'version' => 'MAX({{agent}}.[[version]])',
                        'battles' => 'COUNT(*)',
                        'users' => 'COUNT(DISTINCT {{%battle3}}.[[user_id]])',
                    ])
                    ->groupBy(['{{%battle3}}.[[agent_id]]'])
                    ->asArray()
                    ->all(),
            );
            usort($versions, static fn (array $a, array $b): int => version_compare($b['version'], $a['version']));
            return $versions;
        } finally {
            unset($tz);
        }
    }

    /**
     * @return Resource<string>
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    private function utc3(): Resource
    {
        $conn = Yii::$app->db;

        $oldTZ = TypeHelper::string($conn->createCommand("SELECT CURRENT_SETTING('TIMEZONE')")->queryScalar());
        $conn->createCommand("SET TIMEZONE TO 'Etc/UTC'")->execute();

        return new Resource($oldTZ, static function (string $oldTZ) use ($conn): void {
            $conn->createCommand(sprintf('SET TIMEZONE TO %s', $conn->quoteValue($oldTZ)))
                ->execute();
        });
    }
}
