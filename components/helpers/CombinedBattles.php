<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Closure;
use DateTimeImmutable;
use Yii;
use app\models\Battle;
use app\models\Battle2;
use app\models\Battle3;
use app\models\Salmon2;
use app\models\Salmon3;
use app\models\User;
use yii\base\Model;
use yii\db\ActiveQuery;

use function array_merge;
use function array_slice;
use function call_user_func;
use function ceil;
use function count;
use function filter_var;
use function is_int;
use function is_string;
use function strtotime;
use function usort;

use const FILTER_VALIDATE_INT;

final class CombinedBattles
{
    /**
     * @return array<Battle|Battle2|Battle3|Salmon2|Salmon3>
     */
    public static function getRecentBattles(int $num = 100): array
    {
        try {
            Yii::beginProfile(__FUNCTION__, __METHOD__);
            return self::getRecentBattlesByQueries(
                [
                    ...combinedBattles\Splatoon3::queries($num),
                    ...combinedBattles\Splatoon2::queries($num),
                ],
                $num,
            );
        } finally {
            Yii::endProfile(__FUNCTION__, __METHOD__);
        }
    }

    /**
     * @return array<Battle|Battle2|Battle3|Salmon2|Salmon3>
     */
    public static function getUserRecentBattles(User $user, int $num = 100): array
    {
        try {
            Yii::beginProfile(__FUNCTION__, __METHOD__);
            return self::getRecentBattlesByQueries(
                [
                    ...combinedBattles\User3::queries($user, $num),
                    ...combinedBattles\User2::queries($user, $num),
                ],
                $num,
                self::getPlayedAt(...),
            );
        } finally {
            Yii::endProfile(__FUNCTION__, __METHOD__);
        }
    }

    /**
     * @param array{
     *   query: ActiveQuery<Battle>|ActiveQuery<Battle2>|ActiveQuery<Battle3>|ActiveQuery<Salmon2>|ActiveQuery<Salmon3>,
     *   callback?: callable(ActiveQuery, ?DateTimeImmutable): void,
     * }[] $queries
     * @param (Closure(Battle|Battle2|Battle3|Salmon2|Salmon3|null): ?int)|null $timeOf
     *   The time to order the battles by, which the queries must order and filter by as well;
     *   the creation time by default
     * @return array<Battle|Battle2|Battle3|Salmon2|Salmon3>
     */
    public static function getRecentBattlesByQueries(array $queries, int $num = 100, ?Closure $timeOf = null): array
    {
        $timeOf ??= self::getCreatedAt(...);
        try {
            Yii::beginProfile(__FUNCTION__, __METHOD__);
            $merged = [];
            $threshold = null;
            foreach ($queries as $_) {
                Yii::beginProfile($_['query']->modelClass, __METHOD__);
                $query = clone $_['query'];
                if (isset($_['callback'])) {
                    call_user_func($_['callback'], $query, $threshold);
                }
                if ($list = $query->all()) {
                    $merged = array_merge($merged, $list);
                    usort($merged, static fn ($a, $b): int => $timeOf($b) <=> $timeOf($a));
                    if (count($merged) >= $num) {
                        $threshold = new DateTimeImmutable()
                            ->setTimestamp(TypeHelper::int($timeOf($merged[$num - 1])));
                    }
                    if (count($merged) > ceil($num * 1.2)) {
                        $merged = array_slice($merged, 0, (int)ceil($num * 1.2));
                    }
                }
                Yii::endProfile($_['query']->modelClass, __METHOD__);
            }
            $orderByClass = [
                Battle::class => 1,
                Battle2::class => 2,
                Salmon2::class => 3,
                Battle3::class => 4,
                Salmon3::class => 5,
            ];
            usort($merged, static fn ($a, $b): int => $timeOf($b) <=> $timeOf($a)
                    ?: $orderByClass[$b::class] <=> $orderByClass[$a::class]
                    ?: $b->id <=> $a->id);
            return array_slice($merged, 0, $num);
        } finally {
            Yii::endProfile(__FUNCTION__, __METHOD__);
        }
    }

    /**
     * @param Battle|Battle2|Battle3|Salmon2|Salmon3|null $model
     */
    private static function getCreatedAt(?Model $model): ?int
    {
        return match (true) {
            $model === null => null,
            $model instanceof Battle, $model instanceof Battle2, $model instanceof Salmon2 => $model->getCreatedAt(),
            default => self::prepareTimestamp($model->created_at),
        };
    }

    /**
     * Returns the time when the battle was played, or the creation time if it is not known
     *
     * Only the battles of Splatoon 3 are ordered by it; the ones of Splatoon 2 keep the creation time.
     *
     * @param Battle|Battle2|Battle3|Salmon2|Salmon3|null $model
     */
    private static function getPlayedAt(?Model $model): ?int
    {
        return match (true) {
            $model instanceof Battle3 => self::prepareTimestamp($model->end_at ?? $model->created_at),
            $model instanceof Salmon3 => self::prepareTimestamp($model->start_at ?? $model->created_at),
            default => self::getCreatedAt($model),
        };
    }

    /**
     * @param int|string|null $value
     */
    private static function prepareTimestamp($value): ?int
    {
        $intVal = filter_var($value, FILTER_VALIDATE_INT);
        if (is_int($intVal)) {
            return $intVal;
        }

        if (is_string($value)) {
            $intVal = @strtotime($value);
            if (is_int($intVal)) {
                return $intVal;
            }
        }

        return null;
    }
}
