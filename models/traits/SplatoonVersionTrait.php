<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeInterface;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeHelper;
use app\models\SplatoonVersion;

/**
 * Implements what gii does not generate for SplatoonVersion
 */
#[InjectTo([SplatoonVersion::class])]
trait SplatoonVersionTrait
{
    public static function findCurrentVersion(?DateTimeInterface $at = null): ?self
    {
        return static::find()
            ->andWhere(['<=', 'released_at', ($at ?? DateTimeHelper::now())->format(DateTimeInterface::ATOM)])
            ->orderBy('[[released_at]] DESC')
            ->limit(1)
            ->one();
    }
}
