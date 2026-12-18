<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\users;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\StatEntireSalmon3;
use yii\db\Connection;
use yii\db\Query;
use yii\db\Transaction;

use const SORT_ASC;

trait Salmon3
{
    /**
     * @return list<array{date: string, job: int, user: int}>
     */
    protected function getPostStatsSalmon3(): array
    {
        $stats = [];
        Yii::$app->db->transaction(
            function (Connection $db) use (&$stats): void {
                $db->createCommand("SET LOCAL TIMEZONE TO 'Etc/UTC'")->execute();

                $lastSummariedDate = null;
                foreach ($this->getPostStatsSummarizedSalmon3($db) as $model) {
                    $stats[] = [
                        'date' => $model->date,
                        'job' => $model->jobs,
                        'user' => $model->users,
                    ];
                    $lastSummariedDate = $model->date;
                }

                $query = new Query()
                    ->select([
                        'date' => '{{%salmon3}}.[[created_at]]::date',
                        'jobs' => 'COUNT({{%salmon3}}.*)',
                        'users' => 'COUNT(DISTINCT {{%salmon3}}.[[user_id]])',
                    ])
                    ->from('{{%salmon3}}')
                    ->andWhere(['{{%salmon3}}.[[is_deleted]]' => false])
                    ->groupBy('{{%salmon3}}.[[created_at]]::date')
                    ->orderBy(['date' => SORT_ASC]);

                if ($lastSummariedDate !== null) {
                    // The summary has every day up to $lastSummariedDate, so start on the next day
                    $query->andWhere([
                        '>=',
                        '{{%salmon3}}.[[created_at]]',
                        new DateTimeImmutable($lastSummariedDate . 'T00:00:00+00:00')
                            ->add(new DateInterval('P1D'))
                            ->format(DateTime::ATOM),
                    ]);
                }

                foreach ($query->all($db) as $row) {
                    $row = TypeHelper::array($row);
                    $stats[] = [
                        'date' => TypeHelper::string($row['date']),
                        'job' => TypeHelper::int($row['jobs']),
                        'user' => TypeHelper::int($row['users']),
                    ];
                }
            },
            Transaction::REPEATABLE_READ,
        );

        return $stats;
    }

    /**
     * @return StatEntireSalmon3[]
     */
    private function getPostStatsSummarizedSalmon3(Connection $db): array
    {
        return StatEntireSalmon3::find()
            ->orderBy(['date' => SORT_ASC])
            ->all($db);
    }
}
