<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Special2;
use app\models\Weapon2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Special2
 *
 * @property Weapon2[] $weapons
 */
#[InjectTo([Special2::class])]
trait Special2Trait
{
    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['special_id' => 'id']);
    }
}
