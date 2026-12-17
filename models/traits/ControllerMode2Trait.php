<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\ControllerMode2;
use app\models\Playstyle2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for ControllerMode2
 *
 * @property Playstyle2[] $playstyles
 */
#[InjectTo([ControllerMode2::class])]
trait ControllerMode2Trait
{
    /**
     * @return ActiveQuery<Playstyle2>
     */
    public function getPlaystyles(): ActiveQuery
    {
        return $this->hasMany(Playstyle2::class, ['controller_mode_id' => 'id']);
    }
}
