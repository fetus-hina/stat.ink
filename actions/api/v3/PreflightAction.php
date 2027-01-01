<?php

/**
 * @copyright Copyright (C) 2023-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v3;

use Yii;
use app\components\helpers\PreflightHeaders;
use app\enums\HttpStatus;
use yii\base\Action;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

final class PreflightAction extends Action
{
    public bool $isDeletable = false;

    public function run(): Response
    {
        if (Yii::$app->request->method !== 'OPTIONS') {
            throw new MethodNotAllowedHttpException();
        }

        $headers = PreflightHeaders::create(
            $this->isDeletable
                ? ['DELETE', 'GET', 'HEAD', 'OPTIONS', 'POST', 'PUT']
                : ['GET', 'HEAD', 'OPTIONS', 'POST', 'PUT'],
        );
        $res = Yii::$app->response;
        foreach ($headers as $name => $value) {
            $res->headers->set($name, $value);
        }

        $res->statusCode = HttpStatus::NoContent->value;
        return $res;
    }
}
