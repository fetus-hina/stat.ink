<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\Region2;
use app\models\Salmon2;
use app\models\User;
use yii\db\ActiveQuery;
use yii\db\Query;

use const SORT_ASC;
use const SORT_DESC;

/**
 * Gives the Splatoon 2 Salmon Run results and Splatfest region of the users
 *
 * @property-read Region2 $guessedSplatfest2Region
 * @property-read Salmon2[] $salmonResults
 */
#[InjectTo([User::class])]
trait UserSplatoon2Trait
{
    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmonResults(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['user_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    public function getGuessedSplatfest2Region(): Region2
    {
        $regionID = new Query()
            ->select([
                'id' => '{{region2}}.[[id]]',
            ])
            ->from('battle2')
            ->innerJoin('mode2', '{{battle2}}.[[mode_id]] = {{mode2}}.[[id]]')
            ->innerJoin('lobby2', '{{battle2}}.[[lobby_id]] = {{lobby2}}.[[id]]')
            ->innerJoin('rule2', '{{battle2}}.[[rule_id]] = {{rule2}}.[[id]]')
            ->innerJoin('splatfest2', '{{battle2}}.[[end_at]] <@ {{splatfest2}}.[[query_term]]')
            ->innerJoin('splatfest2_region', '{{splatfest2}}.[[id]] = {{splatfest2_region}}.[[fest_id]]')
            ->innerJoin('region2', '{{splatfest2_region}}.[[region_id]] = {{region2}}.[[id]]')
            ->andWhere([
                '{{battle2}}.[[user_id]]' => (int)$this->id,
                '{{mode2}}.[[key]]' => 'fest',
                '{{rule2}}.[[key]]' => 'nawabari', // It should be Turf War
                '{{lobby2}}.[[key]]' => ['standard', 'fest_normal', 'squad_4'],
            ])
            ->groupBy([
                '{{region2}}.[[id]]',
            ])
            ->orderBy([
                'COUNT(*)' => SORT_DESC,
                '{{region2}}.[[id]]' => SORT_ASC,
            ])
            ->limit(1)
            ->scalar();
        return TypeHelper::instanceOf(
            (!TypeHelper::isBlank($regionID) ? Region2::findOne(['id' => (int)$regionID]) : null)
                ?? Region2::findOne(['key' => 'jp']), // default
            Region2::class,
        );
    }
}
