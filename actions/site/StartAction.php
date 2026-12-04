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
        switch (strtolower(Yii::$app->language)) {
            case 'ja-jp':
                return $this->controller->render('start.ja.php');

            default:
                return $this->controller->render('start.en.php');
        }
    }
}
