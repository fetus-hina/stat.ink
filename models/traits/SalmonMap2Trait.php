<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\SalmonMap2;
use app\models\SalmonSchedule2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for SalmonMap2
 *
 * @property SalmonSchedule2[] $schedules
 */
#[InjectTo([SalmonMap2::class])]
trait SalmonMap2Trait
{
    /**
     * @return ActiveQuery<SalmonSchedule2>
     */
    public function getSchedules(): ActiveQuery
    {
        return $this->hasMany(SalmonSchedule2::class, ['map_id' => 'id']);
    }
}
