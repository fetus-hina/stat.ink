<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\salmon;

use Override;
use Yii;
use app\enums\HttpStatus;
use app\models\Salmon2;
use app\models\api\v2\salmon\IndexFilterForm;
use yii\base\Action;
use yii\helpers\ArrayHelper;
use yii\web\UnauthorizedHttpException;

final class IndexAction extends Action
{
    public bool $isAuthMode = false;

    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';
    }

    /**
     * @return array<mixed>
     */
    public function run(): array
    {
        $resp = Yii::$app->getResponse();
        $resp->format = 'compact-json';

        $form = Yii::createObject([
            'class' => IndexFilterForm::class,
        ]);
        $form->load(Yii::$app->getRequest()->get(), '');
        if ($this->isAuthMode) {
            if (($user = Yii::$app->getUser()->getIdentity()) === null) {
                throw new UnauthorizedHttpException('Unauthorized');
            }

            $form->screen_name = $user->screen_name;
        }

        if (($query = $form->find()) === null) {
            $resp->statusCode = HttpStatus::BadRequest->value;
            return $form->getErrors();
        }

        /**
         * @var Salmon2[] $models
         */
        $models = $query->all();

        return ArrayHelper::getColumn(
            $models,
            static fn (Salmon2 $model): array|int|null => $form->only === 'splatnet_number'
                ? $model->splatnet_number
                : $model->toJsonArray(),
        );
    }
}
