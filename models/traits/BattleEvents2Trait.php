<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\components\behaviors\CompressBehavior;
use app\models\Battle2;
use app\models\BattleEvents2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for BattleEvents2
 *
 * @property Battle2 $battle2
 */
#[InjectTo([BattleEvents2::class])]
trait BattleEvents2Trait
{
    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => CompressBehavior::class,
                'attribute' => 'events',
            ],
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'id']);
    }
}
