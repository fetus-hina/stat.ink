<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\feed;

use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use yii\base\Action;
use yii\web\Controller;
use yii\web\Response;

/**
 * Redirects the old URL of the feed to the current one
 */
final class CompatUserAction extends Action
{
    public function run(string $screen_name, string $lang, string $type): Response
    {
        return TypeHelper::instanceOf($this->controller, Controller::class)->redirect(
            [
                '/feed/user',
                'screen_name' => $screen_name,
                'lang' => $lang,
                'type' => $type,
            ],
            HttpStatus::PermanentRedirect->value,
        );
    }
}
