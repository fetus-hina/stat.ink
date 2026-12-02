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
use app\models\Battle3;
use app\models\Salmon3;
use app\models\User;
use yii\db\ActiveQuery;

use const SORT_DESC;

/**
 * The queries of the recent battles of a user in Splatoon 3, by the time when they were played
 *
 * The order and the filter match CombinedBattles::getPlayedAt(): the end (battles) or the start
 * (jobs), or the creation time if it is not known.
 */
final class User3
{
    /**
     * @return list<array{
     *   query: ActiveQuery<Battle3>|ActiveQuery<Salmon3>,
     *   callback: Closure(ActiveQuery, ?DateTimeImmutable): void,
     * }>
     */
    public static function queries(User $user, int $num): array
    {
        return [
            [
                'query' => Battle3::find()
                    ->andWhere([
                        'user_id' => $user->id,
                        'is_deleted' => false,
                    ])
                    ->with([
                        'battleImageResult3',
                        'event',
                        'lobby',
                        'map',
                        'result',
                        'rule',
                        'user',
                        'user.userIcon',
                    ])
                    ->limit($num)
                    ->orderBy([
                        'COALESCE({{%battle3}}.[[end_at]], {{%battle3}}.[[created_at]])' => SORT_DESC,
                    ]),
                'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t): void {
                    if (!$t) {
                        return;
                    }
                    $q->andWhere([
                        '>=',
                        'COALESCE({{%battle3}}.[[end_at]], {{%battle3}}.[[created_at]])',
                        $t->format(DateTime::ATOM),
                    ]);
                },
            ],
            [
                'query' => Salmon3::find()
                    ->andWhere([
                        'user_id' => $user->id,
                        'is_deleted' => false,
                    ])
                    ->with([
                        'bigStage',
                        'kingSalmonid',
                        'stage',
                        'user',
                        'user.userIcon',
                    ])
                    ->limit($num)
                    ->orderBy([
                        'COALESCE({{%salmon3}}.[[start_at]], {{%salmon3}}.[[created_at]])' => SORT_DESC,
                    ]),
                'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t): void {
                    if (!$t) {
                        return;
                    }
                    $q->andWhere([
                        '>=',
                        'COALESCE({{%salmon3}}.[[start_at]], {{%salmon3}}.[[created_at]])',
                        $t->format(DateTime::ATOM),
                    ]);
                },
            ],
        ];
    }
}
