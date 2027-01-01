<?php

/**
 * @copyright Copyright (C) 2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\compat;

use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use yii\web\Controller;
use yii\web\Response;

/**
 * Redirects the old URLs of the pages of Splatoon 1 (/u/...) to the current ones
 */
trait RedirectTrait
{
    /**
     * @param array<int|string, mixed> $url
     */
    private function redirect(array $url): Response
    {
        return TypeHelper::instanceOf($this->controller, Controller::class)->redirect($url, HttpStatus::PermanentRedirect->value);
    }
}
