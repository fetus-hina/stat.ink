<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Query;

final class m191115_113155_queue_priority extends Migration
{
    #[Override]
    public function safeUp()
    {
        if (!$this->hasQueueTable()) {
            return true;
        }

        $priorities = $this->getPriorities();
        $sql = vsprintf('UPDATE {{queue}} SET [[priority]] = %s', [
            vsprintf('(CASE %s ELSE 1024 END)', [
                implode(' ', array_map(
                    static fn (string $jobName, int $priority): string => vsprintf('WHEN %s THEN %d', [
                        sprintf('[[job]] LIKE %s', Yii::$app->db->quoteValue(
                            '%' . $jobName . '%', // 既知の値しか入らないのでエスケープ省略
                        )),
                        $priority,
                    ]),
                    array_keys($priorities),
                    array_values($priorities),
                )),
            ]),
        ]);
        $this->execute($sql);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        if (!$this->hasQueueTable()) {
            return true;
        }

        $this->update('queue', ['priority' => 1024], '1 = 1');

        return true;
    }

    private function hasQueueTable(): bool
    {
        $q = (new Query())
            ->select(['count' => 'COUNT(*)'])
            ->from('{{information_schema}}.{{tables}}')
            ->andWhere(['and',
                ['{{tables}}.[[table_name]]' => 'queue'],
            ]);
        return $q->scalar() > 0;
    }

    /**
     * @return array<string, int>
     */
    private function getPriorities(): array
    {
        $defautPriority = 1024;
        return [
            'SlackJob' => $defautPriority - 3,
            'OstatusJob' => $defautPriority - 2,
            'UserStatsJob' => $defautPriority - 1,
        ];
    }
}
