<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\downloadStats\IndexAction;
use app\actions\downloadStats\WeaponRuleMapAction;
use app\components\web\Controller;
use yii\filters\VerbFilter;

final class DownloadStatsController extends Controller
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
                    '*' => [ 'head', 'get' ],
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'index' => [ 'class' => IndexAction::class ],
            'weapon-rule-map' => [ 'class' => WeaponRuleMapAction::class ],
        ];
    }
}
