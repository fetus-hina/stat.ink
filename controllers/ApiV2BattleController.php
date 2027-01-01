<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\api\v2\battle\CreateAction;
use app\actions\api\v2\battle\IndexAction;
use app\actions\api\v2\battle\OptionsAction;
use app\actions\api\v2\battle\ViewAction;
use app\components\filters\auth\RequestBodyAuth;
use yii\filters\ContentNegotiator;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;
use yii\web\Response;

use function array_merge;

final class ApiV2BattleController extends Controller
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
        return array_merge(parent::behaviors(), [
            'contentNegotiator' => [
                'class' => ContentNegotiator::class,
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                ],
            ],
            'authenticator' => [
                'class' => CompositeAuth::class,
                'authMethods' => [
                    HttpBearerAuth::class,
                    ['class' => RequestBodyAuth::class, 'tokenParam' => 'apikey'],
                ],
                'except' => [
                    'options',
                    'postable-options',
                ],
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
            'index' => ['GET', 'HEAD'],
            'index-with-auth' => ['GET', 'HEAD'],
            'view' => ['GET', 'HEAD'],
            'create' => ['POST'],
            'options' => ['OPTIONS'],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'create' => CreateAction::class,
            'index' => [
                'class' => IndexAction::class,
                'isAuthMode' => false,
            ],
            'index-with-auth' => [
                'class' => IndexAction::class,
                'isAuthMode' => true,
            ],
            'options' => [
                'class' => OptionsAction::class,
                'isPostable' => false,
            ],
            'postable-options' => [
                'class' => OptionsAction::class,
                'isPostable' => true,
            ],
            'view' => ViewAction::class,
        ];
    }
}
