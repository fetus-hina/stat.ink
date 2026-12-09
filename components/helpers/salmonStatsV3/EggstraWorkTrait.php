<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\salmonStatsV3;

use DateTimeImmutable;
use Throwable;
use Yii;
use app\components\helpers\db\TransactionFailure;
use app\models\User;
use app\models\UserStatEggstraWork3;
use yii\db\Connection;
use yii\db\Query;
use yii\helpers\Json;

trait EggstraWorkTrait
{
    protected static function createEggstraWorkStats(
        Connection $db,
        User $user,
        DateTimeImmutable $now,
    ): bool {
        try {
            UserStatEggstraWork3::deleteAll([
                'user_id' => $user->id,
            ]);

            foreach (self::makeEggstraWorkStats($db, $user) as $row) {
                $model = Yii::createObject(UserStatEggstraWork3::class);
                $model->attributes = $row;
                if (!$model->save()) {
                    return TransactionFailure::rollBack(
                        $db,
                        'Failed to save: ' . Json::encode($model->getErrors()),
                        __METHOD__,
                    );
                }
            }

            return true;
        } catch (Throwable $e) {
            return TransactionFailure::rollBack($db, $e, __METHOD__);
        }
    }

    /**
     * @return array<array<string, mixed>>
     */
    private static function makeEggstraWorkStats(Connection $db, User $user): array
    {
        return new Query()
            ->select([
                'user_id' => '{{%salmon3}}.[[user_id]]',
                'schedule_id' => '{{%salmon3}}.[[schedule_id]]',
                'golden_eggs' => 'MAX({{%salmon3}}.[[golden_eggs]])',
            ])
            ->from('{{%salmon3}}')
            ->innerJoin(
                '{{%salmon_schedule3}}',
                '{{%salmon3}}.[[schedule_id]] = {{%salmon_schedule3}}.[[id]]',
            )
            ->andWhere(['and',
                [
                    '{{%salmon3}}.[[is_automated]]' => true,
                    '{{%salmon3}}.[[is_deleted]]' => false,
                    '{{%salmon3}}.[[is_eggstra_work]]' => true,
                    '{{%salmon3}}.[[is_private]]' => false,
                    '{{%salmon3}}.[[user_id]]' => $user->id,
                    '{{%salmon_schedule3}}.[[is_eggstra_work]]' => true,
                ],
                ['not', ['{{%salmon3}}.[[golden_eggs]]' => null]],
                ['>=', '{{%salmon3}}.[[golden_eggs]]', 0],
            ])
            ->groupBy([
                '{{%salmon3}}.[[user_id]]',
                '{{%salmon3}}.[[schedule_id]]',
            ])
            ->all($db);
    }
}
