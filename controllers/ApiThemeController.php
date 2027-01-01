<?php

/**
 * @copyright Copyright (C) 2019-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\api\internal\SetThemeAction;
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

    #[Override]
    public function actions(): array
    {
        return [
            'set' => SetThemeAction::class,
        ];
    }
}
