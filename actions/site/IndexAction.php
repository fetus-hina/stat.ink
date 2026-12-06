<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site;

use Override;
use app\components\helpers\DateTimeHelper;
use yii\web\ViewAction as BaseAction;

final class IndexAction extends BaseAction
{
    #[Override]
    public function run(): string
    {
        $time = DateTimeHelper::requestTime();
        return $this->controller->render('index', [
            'enableAnniversary' => (1474729200 <= $time && $time <= 1474988400),
        ]);
    }
}
