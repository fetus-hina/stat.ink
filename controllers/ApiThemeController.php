<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\web\Controller;
use yii\filters\VerbFilter;

final class ApiThemeController extends Controller
{
    #[Override]
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'set' => [ 'post' ],
                ],
            ],
        ];
    }

    public function actionSet(): bool
    {
        $resp = Yii::$app->response;
        $resp->format = 'json';

        $theme = Yii::$app->theme;
        $themeId = TypeHelper::stringOrNull(Yii::$app->request->post('theme')) ?? '';
        if ($theme->isValidTheme($themeId)) {
            Yii::$app->theme->setTheme($themeId);
            return true;
        }

        $resp->statusCode = 400;
        return false;
    }
}
