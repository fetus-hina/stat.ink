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
use yii\db\ActiveQuery;

use const SORT_DESC;

/**
 * The queries of the recent battles of Splatoon 3 for the top page
 */
final class Splatoon3
{
    /**
     * @return list<array{
     *   query: ActiveQuery<Battle3>|ActiveQuery<Salmon3>,
     *   callback: Closure(ActiveQuery, ?DateTimeImmutable): void,
     * }>
     */
    public static function queries(int $num): array
    {
        return [
            [
                'query' => Battle3::find()
                    ->innerJoinWith('user', true)
                    ->with([
                        'battleImageResult3',
                        'event',
                        'lobby',
                        'map',
                        'result',
                        'rule',
                        'user.userIcon',
                    ])
                    ->andWhere([
                        '{{%battle3}}.[[is_deleted]]' => false,
                        '{{user}}.[[hide_data_on_toppage]]' => false,
                    ])
                    ->limit($num)
                    ->orderBy([
                        '{{%battle3}}.[[id]]' => SORT_DESC,
                    ]),
                'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t): void {
                    if ($t === null) {
                        return;
                    }
                    $q->andWhere(['>=', '{{%battle3}}.[[created_at]]', $t->format(DateTime::ATOM)]);
                },
            ],
            [
                'query' => Salmon3::find()
                    ->innerJoinWith('user', true)
                    ->with([
                        'bigStage',
                        'kingSalmonid',
                        'stage',
                        'user.userIcon',
                    ])
                    ->andWhere([
                        '{{%salmon3}}.[[is_deleted]]' => false,
                        '{{user}}.[[hide_data_on_toppage]]' => false,
                    ])
                    ->limit($num)
                    ->orderBy([
                        '{{%salmon3}}.[[id]]' => SORT_DESC,
                    ]),
                'callback' => static function (ActiveQuery $q, ?DateTimeImmutable $t): void {
                    if ($t === null) {
                        return;
                    }
                    $q->andWhere(['>=', '{{%salmon3}}.[[created_at]]', $t->format(DateTime::ATOM)]);
                },
            ],
        ];
    }
}
