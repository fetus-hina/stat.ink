<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Battle;
use app\models\BattleEditHistory;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for BattleEditHistory
 *
 * @property Battle|null $battle
 */
#[InjectTo([BattleEditHistory::class])]
trait BattleEditHistoryTrait
{
    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle::class, ['id' => 'battle_id']);
    }
}
