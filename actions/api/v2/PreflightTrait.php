<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2;

use Yii;
use app\components\helpers\PreflightHeaders;
use app\enums\HttpStatus;
use yii\web\Response;

trait PreflightTrait
{
    private function preflight(bool $postable): Response
    {
        $res = Yii::$app->response;
        if (Yii::$app->request->method !== 'OPTIONS') {
            $res->statusCode = HttpStatus::MethodNotAllowed->value;
            return $res;
        }

        $headers = PreflightHeaders::create(
            $postable
                ? ['GET', 'HEAD', 'POST', 'OPTIONS']
                : ['GET', 'HEAD', 'OPTIONS'],
        );
        foreach ($headers as $name => $value) {
            $res->headers->set($name, $value);
        }

        $res->statusCode = HttpStatus::NoContent->value;
        return $res;
    }
}
