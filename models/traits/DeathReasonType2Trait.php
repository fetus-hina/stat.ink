<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\DeathReason2;
use app\models\DeathReasonType2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for DeathReasonType2
 *
 * @property DeathReason2[] $deathReasons
 */
#[InjectTo([DeathReasonType2::class])]
trait DeathReasonType2Trait
{
    /**
     * @return ActiveQuery<DeathReason2>
     */
    public function getDeathReasons(): ActiveQuery
    {
        return $this->hasMany(DeathReason2::class, ['type_id' => 'id']);
    }
}
