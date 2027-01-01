<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\feed\CompatUserAction;
use app\actions\feed\User2Action;
use app\actions\feed\User3Action;
use app\actions\feed\UserAction;
use app\components\web\Controller;

final class FeedController extends Controller
{
    #[Override]
    public function actions(): array
    {
        return [
            'compat-user' => CompatUserAction::class,
            'user' => UserAction::class,
            'user-v2' => User2Action::class,
            'user-v3' => User3Action::class,
        ];
    }
}
