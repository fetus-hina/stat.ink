<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\salmon\DeleteAction;
use app\actions\salmon\EditAction;
use app\actions\salmon\FeedAction;
use app\actions\salmon\IndexAction;
use app\actions\salmon\ViewAction;
use app\components\web\Controller;
use app\models\Salmon2;
use yii\filters\AccessControl;
use yii\filters\AccessRule;
use yii\filters\VerbFilter;

final class SalmonController extends Controller
{
    #[Override]
    public $layout = 'main';

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'edit' => ['head', 'get', 'post'],
                    '*' => ['head', 'get'],
                ],
            ],
            [
                'class' => AccessControl::class,
                'only' => [
                    'delete',
                    'edit',
                ],
                'rules' => [
                    [
                        'actions' => [
                            'delete',
                            'edit',
                        ],
                        'roles' => ['@'],
                        'allow' => true,
                    ],
                ],
                'ruleConfig' => [
                    'class' => AccessRule::class,
                    'matchCallback' => static function ($rule, $action): bool {
                        $model = Salmon2::findOne([
                            'id' => Yii::$app->getRequest()->get('id'),
                        ]);
                        if ($model === null) {
                            static::error404();
                        }
                        return $model->isEditable;
                    },
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'delete' => DeleteAction::class,
            'edit' => EditAction::class,
            'feed' => FeedAction::class,
            'index' => IndexAction::class,
            'view' => ViewAction::class,
        ];
    }
}
