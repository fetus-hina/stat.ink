<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperIndex;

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
    public static function index($array, $key, $groups = []): array
    {
        return array_values(parent::index($array, $key, $groups));
    }
}
