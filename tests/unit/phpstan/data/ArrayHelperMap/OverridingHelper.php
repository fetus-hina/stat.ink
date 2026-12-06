<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

use Override;
use yii\helpers\ArrayHelper;

use function array_values;

final class OverridingHelper extends ArrayHelper
{
    /**
     * @param array<mixed> $array
     * @return array<mixed>
     */
    #[Override]
    public static function map($array, $from, $to, $group = null): array
    {
        return array_values(parent::map($array, $from, $to, $group));
    }
}
