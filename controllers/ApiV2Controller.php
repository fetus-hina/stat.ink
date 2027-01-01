<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\api\v2\CauseOfDeathAction;
use app\actions\api\v2\GearAction;
use app\actions\api\v2\MapAction;
use app\actions\api\v2\RuleAction;
use app\actions\api\v2\StageAction;
use app\actions\api\v2\UserStatsAction;
use app\actions\api\v2\WeaponAction;
use app\components\web\Controller;
use yii\filters\VerbFilter;

final class ApiV2Controller extends Controller
{
    #[Override]
    public $enableCsrfValidation = false;

    #[Override]
    public function init(): void
    {
        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';

        parent::init();
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    '*' => ['head', 'get'],
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'cause-of-death' => CauseOfDeathAction::class,
            'gear' => GearAction::class,
            'map' => MapAction::class,
            'rule' => RuleAction::class,
            'stage' => StageAction::class,
            'user-stats' => UserStatsAction::class,
            'weapon' => WeaponAction::class,
        ];
    }
}
