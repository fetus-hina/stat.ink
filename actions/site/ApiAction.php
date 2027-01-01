<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site;

use app\components\helpers\TypeHelper;
use yii\base\Action;
use yii\web\Controller;
use yii\web\Response;

/**
 * Redirects to the document of the API
 */
final class ApiAction extends Action
{
    public function run(): Response
    {
        return TypeHelper::instanceOf($this->controller, Controller::class)
            ->redirect('https://github.com/fetus-hina/stat.ink/blob/master/API.md');
    }
}
