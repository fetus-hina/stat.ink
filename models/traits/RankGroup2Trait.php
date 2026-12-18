<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Rank2;
use app\models\RankGroup2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for RankGroup2
 *
 * @property Rank2[] $ranks
 */
#[InjectTo([RankGroup2::class])]
trait RankGroup2Trait
{
    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRanks(): ActiveQuery
    {
        return $this->hasMany(Rank2::class, ['group_id' => 'id']);
    }
}
