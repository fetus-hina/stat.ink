<?php

/**
 * @copyright Copyright (C) 2019-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal;

use Yii;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use yii\base\Action;

final class SetThemeAction extends Action
{
    public function run(): bool
    {
        $resp = Yii::$app->response;
        $resp->format = 'json';

        $theme = Yii::$app->theme;
        $themeId = TypeHelper::stringOrNull(Yii::$app->request->post('theme')) ?? '';
        if ($theme->isValidTheme($themeId)) {
            Yii::$app->theme->setTheme($themeId);
            return true;
        }

        $resp->statusCode = HttpStatus::BadRequest->value;
        return false;
    }
}
