<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\show\compat\BattleAction;
use app\actions\show\compat\EditBattleAction;
use app\actions\show\compat\UserAction;
use app\actions\show\compat\UserFromtoAction;
use app\actions\show\compat\UserStatByAction;
use app\actions\show\compat\UserStatReportMonthAction;
use app\actions\show\compat\UserStatReportYearAction;
use app\components\web\Controller;

final class ShowCompatController extends Controller
{
    #[Override]
    public $layout = 'main';

    #[Override]
    public function actions(): array
    {
        return [
            'battle' => BattleAction::class,
            'edit-battle' => EditBattleAction::class,
            'user' => UserAction::class,
            'user-fromto' => UserFromtoAction::class,
            'user-stat-by' => UserStatByAction::class,
            'user-stat-report-y' => UserStatReportYearAction::class,
            'user-stat-report-ym' => UserStatReportMonthAction::class,
        ];
    }
}
