<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage;

use Override;
use yii\web\ViewAction as BaseAction;

final class IndexAction extends BaseAction
{
    #[Override]
    public function run(): void
    {
        // イカリング1が2017-09に死んだのでそれを最終としてそこに飛ばす
        $this->controller->redirect([
            'stage/month',
            'year' => 2017,
            'month' => 9,
        ]);
    }
}
