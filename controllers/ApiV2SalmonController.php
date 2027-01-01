<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\api\v2\salmon\IndexAction;
use app\actions\api\v2\salmon\OptionsAction;
use app\actions\api\v2\salmon\PostAction;
use app\actions\api\v2\salmon\PostStatsAction;
use app\actions\api\v2\salmon\ViewAction;
use app\actions\api\v2\salmon\ViewStatsAction;
use yii\filters\ContentNegotiator;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;
use yii\web\Response;

use function array_merge;

final class ApiV2SalmonController extends Controller
{
    #[Override]
    public $enableCsrfValidation = false;

    #[Override]
    public function init(): void
    {
        parent::init();
        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';
    }

    #[Override]
    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'contentNegotiator' => [
                'class' => ContentNegotiator::class,
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                ],
            ],
            'authenticator' => [
                'class' => HttpBearerAuth::class,
                'except' => [ 'options' ],
                'optional' => [
                    'index',
                    'index-with-auth',
                    'view',
                ],
            ],
        ]);
    }

    /**
     * @return array<string, string[]>
     */
    #[Override]
    protected function verbs(): array
    {
        return [
            'create' => ['POST'],
            'create-stats' => ['POST'],
            'index' => ['GET', 'HEAD'],
            'index-with-auth' => ['GET', 'HEAD'],
            'options' => ['OPTIONS'],
            'view' => ['GET', 'HEAD'],
            'view-stats' => ['GET', 'HEAD'],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'create' => PostAction::class,
            'create-stats' => PostStatsAction::class,
            'index' => [
                'class' => IndexAction::class,
                'isAuthMode' => false,
            ],
            'index-with-auth' => [
                'class' => IndexAction::class,
                'isAuthMode' => true,
            ],
            'options' => OptionsAction::class,
            'view' => ViewAction::class,
            'view-stats' => ViewStatsAction::class,
        ];
    }
}
