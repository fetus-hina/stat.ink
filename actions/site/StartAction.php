<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site;

use Override;
use Yii;
use yii\web\ViewAction as BaseAction;

use function strtolower;

final class StartAction extends BaseAction
{
    #[Override]
    public function run(): string
    {
        return match (strtolower(Yii::$app->language)) {
            'ja-jp' => $this->controller->render('start.ja.php'),
            default => $this->controller->render('start.en.php'),
        };
    }
}
