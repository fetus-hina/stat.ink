<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\showUser\ProfileAction;
use app\components\web\Controller;
use yii\filters\VerbFilter;

final class ShowUserController extends Controller
{
    #[Override]
    public $layout = 'main';

    #[Override]
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    '*' => [ 'get' ],
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'profile' => ['class' => ProfileAction::class],
        ];
    }
}
