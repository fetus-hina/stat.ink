<?php

/**
 * @copyright Copyright (C) 2023-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\api\v3\PreflightAction;
use yii\rest\Controller;

final class ApiV3PreflightController extends Controller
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

    /**
     * @inheritdoc
     * @return array<string, string[]>
     */
    #[Override]
    protected function verbs(): array
    {
        return [
            'delete-options' => ['OPTIONS'],
            'post-options' => ['OPTIONS'],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'delete-options' => [
                'class' => PreflightAction::class,
                'isDeletable' => true,
            ],
            'post-options' => [
                'class' => PreflightAction::class,
                'isDeletable' => false,
            ],
        ];
    }
}
