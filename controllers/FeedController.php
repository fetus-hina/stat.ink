<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\feed\User2Action;
use app\actions\feed\User3Action;
use app\actions\feed\UserAction;
use app\components\web\Controller;
use yii\web\Response;

final class FeedController extends Controller
{
    public function actionCompatUser(string $screen_name, string $lang, string $type): Response
    {
        return $this->redirect(
            [
                '/feed/user',
                'screen_name' => $screen_name,
                'lang' => $lang,
                'type' => $type,
            ],
            308,
        );
    }

    #[Override]
    public function actions(): array
    {
        return [
            'user' => [ 'class' => UserAction::class ],
            'user-v2' => [ 'class' => User2Action::class ],
            'user-v3' => [ 'class' => User3Action::class ],
        ];
    }
}
