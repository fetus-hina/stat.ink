<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\DateTimeHelper;
use app\models\Splatfest;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Splatfest
 */
#[InjectTo([Splatfest::class])]
trait SplatfestTrait
{
    public static function findCurrentFest(): ActiveQuery
    {
        $t = DateTimeHelper::isoUtcNow();
        return static::find()
            ->innerJoinWith('region', false)
            ->andWhere(['and',
                ['<=', '{{splatfest}}.[[start_at]]', $t],
                ['>', '{{splatfest}}.[[end_at]]', $t],
            ]);
    }
}
