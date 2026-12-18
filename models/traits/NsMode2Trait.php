<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\NsMode2;
use app\models\Playstyle2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for NsMode2
 *
 * @property Playstyle2[] $playstyles
 */
#[InjectTo([NsMode2::class])]
trait NsMode2Trait
{
    /**
     * @return ActiveQuery<Playstyle2>
     */
    public function getPlaystyles(): ActiveQuery
    {
        return $this->hasMany(Playstyle2::class, ['ns_mode_id' => 'id']);
    }
}
