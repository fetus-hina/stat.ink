<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Battle2;
use app\models\Rank2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Rank2
 *
 * @property Battle2[] $battles
 */
#[InjectTo([Rank2::class])]
trait Rank2Trait
{
    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['rank_id' => 'id']);
    }

    /**
     * @return array{string, int|null}|null
     */
    public static function parseRankNumber(int $rankNumber): ?array
    {
        $numberInRank = $rankNumber % 100;
        $rankNumber = $rankNumber - $numberInRank;
        $model = self::findOne(['int_base' => $rankNumber]);
        if ($model === null) {
            return null;
        }

        if ($model->key !== 's+') {
            return [$model->name, null];
        }

        return [$model->name, $numberInRank];
    }
}
