<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site;

use Yii;
use app\components\helpers\RobotsTxt;
use yii\base\Action;
use yii\web\Response;

use function defined;

final class RobotsAction extends Action
{
    public function run(): Response
    {
        $resp = Yii::$app->response;
        $resp->format = Response::FORMAT_RAW;
        $resp->headers->set('Content-Type', 'text/plain; charset=UTF-8');
        $resp->content = RobotsTxt::content((defined('YII_ENV') ? YII_ENV : '') === 'prod');
        return $resp;
    }
}
