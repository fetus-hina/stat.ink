<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use LogicException;
use app\components\helpers\TypeHelper;
use app\models\User;
use yii\db\Connection;
use yii\db\Query;

trait CachingConditionTrait
{
    /**
     * Returns the last ID and the number of the user's public jobs that match $condition,
     * which change when a job is added or deleted
     *
     * @param array<string, scalar> $condition The values of the columns of salmon3 to match
     * @return array{max: int|null, count: int}
     */
    private function getCachingCondition(Connection $db, User $user, array $condition): array
    {
        // An aggregate query without GROUP BY always returns a row
        $row = new Query()
            ->select([
                'max' => 'MAX([[id]])',
                'count' => 'COUNT(*)',
            ])
            ->from('{{%salmon3}}')
            ->andWhere([
                ...$condition,
                'is_deleted' => false,
                'is_private' => false,
                'user_id' => $user->id,
            ])
            ->one($db);
        if ($row === false) {
            throw new LogicException('The aggregate query returned no rows');
        }

        return [
            'max' => TypeHelper::intOrNull($row['max'] ?? null),
            'count' => TypeHelper::int($row['count'] ?? null),
        ];
    }
}
