<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2;

use Yii;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use yii\base\Action;
use yii\web\Controller;
use yii\web\Response;

use function array_merge;

/**
 * The old name of the stage API
 */
final class MapAction extends Action
{
    public function run(): Response
    {
        return TypeHelper::instanceOf($this->controller, Controller::class)->redirect(
            array_merge(Yii::$app->request->get(), ['/api-v2/stage']),
            HttpStatus::MovedPermanently->value,
        );
    }
}
