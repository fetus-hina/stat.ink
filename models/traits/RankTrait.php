<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\Rank;
use app\models\SafeFindOneTrait;

use function sprintf;

use const SORT_DESC;

/**
 * Implements what gii does not generate for Rank
 */
#[InjectTo([Rank::class])]
trait RankTrait
{
    use SafeFindOneTrait;

    public static function integerToString(?int $intRank): ?string
    {
        if ($intRank === null) {
            return null;
        }

        $rank = static::find()
            ->andWhere(['<=', '{{rank}}.[[int_base]]', $intRank])
            ->orderBy(['int_base' => SORT_DESC])
            ->limit(1)
            ->one();

        if ($rank === null) {
            return null;
        }

        return sprintf(
            '%s %d',
            Yii::t('app-rank', $rank->name),
            $intRank - $rank->int_base,
        );
    }
}
