<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\BattlePlayer;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for BattlePlayer
 */
#[InjectTo([BattlePlayer::class])]
trait BattlePlayerTrait
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()
            ->with(['rank', 'weapon']);
    }
}
