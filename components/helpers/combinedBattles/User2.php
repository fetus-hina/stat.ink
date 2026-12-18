<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\combinedBattles;

use Closure;
use DateTime;
use DateTimeImmutable;
use app\models\Battle2;
use app\models\Salmon2;
use app\models\User;
use yii\db\ActiveQuery;

use const SORT_DESC;

/**
 * The queries of the recent battles of a user in Splatoon 2
 */
final class User2
{
    /**
     * @return list<array{
     *   query: ActiveQuery<Battle2>|ActiveQuery<Salmon2>,
     *   callback: Closure(ActiveQuery, ?DateTimeImmutable): void,
     * }>
     */
    public static function queries(User $user, int $num): array
    {
        return [
            [
                'query' => Battle2::find()
                    ->andWhere(['user_id' => $user->id])
                    ->with([
                        'battleImageResult',
                        'lobby',
                        'map',
                        'mode',
                        'rule',
                        'user',
                        'user.userIcon',
                    ])
                    ->limit($num)
                    ->orderBy(['battle2.id' => SORT_DESC]),
                'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t): void {
                    if ($t === null) {
                        return;
                    }
                    $q->andWhere(['>=', 'battle2.created_at', $t->format(DateTime::ATOM)]);
                },
            ],
            [
                'query' => Salmon2::find()
                    ->andWhere(['user_id' => $user->id])
                    ->with([
                        'stage',
                        'user',
                        'user.userIcon',
                    ])
                    ->limit($num)
                    ->orderBy(['salmon2.id' => SORT_DESC]),
                'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t): void {
                    if ($t === null) {
                        return;
                    }
                    $q->andWhere(['>=', 'salmon2.created_at', $t->format(DateTime::ATOM)]);
                },
            ],
        ];
    }
}
