<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use app\models\StatSalmon2ClearRate;
use yii\web\ViewAction;

use const SORT_ASC;

final class SalmonClearAction extends ViewAction
{
    #[Override]
    public function run(): string
    {
        return $this->controller->render('salmon-clear', [
            'models' => StatSalmon2ClearRate::find()
                ->with('stage')
                ->orderBy(['stage_id' => SORT_ASC])
                ->all(),
        ]);
    }
}
