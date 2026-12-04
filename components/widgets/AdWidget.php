<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use yii\base\Widget;

/**
 * @deprecated
 */
final class AdWidget extends Widget
{
    #[Override]
    public function run(): string
    {
        return '';
    }
}
