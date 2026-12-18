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
 * (jobs), or the creation time if it is not known. The battles that know the time are fetched in
 * the order of the indexes on (user_id, end_at/start_at, id), and the few that do not are fetched
 * separately in the order of the creation time.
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
            self::entry(self::battles($user), $num, '{{%battle3}}', 'end_at', true),
            self::entry(self::battles($user), $num, '{{%battle3}}', 'end_at', false),
            self::entry(self::jobs($user), $num, '{{%salmon3}}', 'start_at', true),
            self::entry(self::jobs($user), $num, '{{%salmon3}}', 'start_at', false),
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    private static function battles(User $user): ActiveQuery
    {
        return Battle3::find()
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
            ]);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    private static function jobs(User $user): ActiveQuery
    {
        return Salmon3::find()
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
            ]);
    }

    /**
     * Returns the query of the battles that know the played time, or the ones that do not
     *
     * @template T of Battle3|Salmon3
     * @param ActiveQuery<T> $query
     * @return array{query: ActiveQuery<T>, callback: Closure(ActiveQuery, ?DateTimeImmutable): void}
     */
    private static function entry(
        ActiveQuery $query,
        int $num,
        string $table,
        string $timeColumn,
        bool $knowsTime,
    ): array {
        $playedAt = "{$table}.[[{$timeColumn}]]";
        $orderBy = $knowsTime ? $playedAt : "{$table}.[[created_at]]";

        return [
            'query' => $query
                ->andWhere($knowsTime ? ['not', [$playedAt => null]] : [$playedAt => null])
                ->limit($num)
                ->orderBy([
                    $orderBy => SORT_DESC,
                    "{$table}.[[id]]" => SORT_DESC,
                ]),
            'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t) use ($orderBy): void {
                if ($t !== null) {
                    $q->andWhere(['>=', $orderBy, $t->format(DateTime::ATOM)]);
                }
            },
        ];
    }
}
