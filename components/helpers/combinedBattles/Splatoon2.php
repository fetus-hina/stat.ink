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
use yii\db\ActiveQuery;

use const SORT_DESC;

/**
 * The queries of the recent battles of Splatoon 2 for the top page
 */
final class Splatoon2
{
    /**
     * @return list<array{
     *   query: ActiveQuery<Battle2>|ActiveQuery<Salmon2>,
     *   callback: Closure(ActiveQuery, ?DateTimeImmutable): void,
     * }>
     */
    public static function queries(int $num): array
    {
        return [
            [
                'query' => Battle2::find()
                    ->innerJoinWith('user', true)
                    ->with([
                        'battleImageResult',
                        'lobby',
                        'map',
                        'mode',
                        'rule',
                        'user.userIcon',
                    ])
                    ->andWhere([
                        '{{user}}.[[hide_data_on_toppage]]' => false,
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
                    ->innerJoinWith('user', true)
                    ->with([
                        'stage',
                        'user.userIcon',
                    ])
                    ->andWhere([
                        '{{user}}.[[hide_data_on_toppage]]' => false,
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
