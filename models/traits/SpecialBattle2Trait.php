<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Battle2;
use app\models\SpecialBattle2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for SpecialBattle2
 *
 * @property Battle2[] $battles
 */
#[InjectTo([SpecialBattle2::class])]
trait SpecialBattle2Trait
{
    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['special_battle_id' => 'id']);
    }
}
