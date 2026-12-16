<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Mode2;
use app\models\ModeRule2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Mode2
 *
 * @property ModeRule2[] $modeRules
 */
#[InjectTo([Mode2::class])]
trait Mode2Trait
{
    /**
     * @return ActiveQuery<ModeRule2>
     */
    public function getModeRules(): ActiveQuery
    {
        return $this->hasMany(ModeRule2::class, ['mode_id' => 'id']);
    }
}
