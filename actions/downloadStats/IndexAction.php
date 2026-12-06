<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\downloadStats;

use Override;
use yii\web\ViewAction;

final class IndexAction extends ViewAction
{
    #[Override]
    public function run(): string
    {
        return $this->controller->render('index', []);
    }
}
