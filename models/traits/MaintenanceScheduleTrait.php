<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\MaintenanceSchedule;
use app\models\query\MaintenanceScheduleQuery;

/**
 * Implements what gii does not generate for MaintenanceSchedule
 */
#[InjectTo([MaintenanceSchedule::class])]
trait MaintenanceScheduleTrait
{
    #[Override]
    public static function find(): MaintenanceScheduleQuery
    {
        return new MaintenanceScheduleQuery(static::class);
    }
}
