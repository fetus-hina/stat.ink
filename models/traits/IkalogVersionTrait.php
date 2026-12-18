<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\IkalogVersion;

use function preg_quote;
use function sprintf;

/**
 * Implements what gii does not generate for IkalogVersion
 */
#[InjectTo([IkalogVersion::class])]
trait IkalogVersionTrait
{
    public static function findOneByRevision(string $rev): ?static
    {
        $regex = sprintf('^%s.+', preg_quote($rev, ''));
        return static::find()
            ->andWhere(['~*', '{{ikalog_version}}.[[revision]]', $regex])
            ->one();
    }
}
