<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Battle2;
use app\models\BattlePlayer2;
use app\models\Species2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Species2
 *
 * @property Battle2[] $battles
 * @property BattlePlayer2[] $battlePlayers
 */
#[InjectTo([Species2::class])]
trait Species2Trait
{
    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['species_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayers(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['species_id' => 'id']);
    }
}
