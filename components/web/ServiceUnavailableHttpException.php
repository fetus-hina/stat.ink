<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use Throwable;
use app\enums\HttpStatus;
use yii\web\HttpException;

final class ServiceUnavailableHttpException extends HttpException
{
    public function __construct(?string $message = null, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(HttpStatus::ServiceUnavailable->value, $message, $code, $previous);
    }
}
