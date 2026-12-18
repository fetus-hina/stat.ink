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
use app\models\Battle2;
use app\models\SplatoonVersion2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for SplatoonVersion2
 *
 * @property Battle2[] $battles
 */
#[InjectTo([SplatoonVersion2::class])]
trait SplatoonVersion2Trait
{
    public static function findCurrentVersion(?DateTimeInterface $at = null): ?self
    {
        return static::find()
            ->andWhere(['<=', 'released_at', ($at ?? DateTimeHelper::now())->format(DateTimeInterface::ATOM)])
            ->orderBy('[[released_at]] DESC')
            ->limit(1)
            ->one();
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['version_id' => 'id']);
    }
}
