<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\api\v1\BattleAction;
use app\actions\api\v1\DeathReasonAction;
use app\actions\api\v1\GearAction;
use app\actions\api\v1\MapAction;
use app\actions\api\v1\RuleAction;
use app\actions\api\v1\UserAction;
use app\actions\api\v1\WeaponAction;
use app\actions\api\v1\WeaponTrendsAction;
use app\components\web\Controller;
use yii\filters\VerbFilter;

final class ApiV1Controller extends Controller
{
    #[Override]
    public $enableCsrfValidation = false;

    #[Override]
    public function init(): void
    {
        Yii::$app->language = 'en-us';
        parent::init();
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'battle' => [
                        'delete',
                        'get',
                        'head',
                        'patch',
                        'post',
                    ],
                    '*' => [ 'head', 'get' ],
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'battle' => BattleAction::class,
            'death-reason' => DeathReasonAction::class,
            'gear' => GearAction::class,
            'map' => MapAction::class,
            'rule' => RuleAction::class,
            'user' => UserAction::class,
            'weapon' => WeaponAction::class,
            'weapon-trends' => WeaponTrendsAction::class,
        ];
    }
}
