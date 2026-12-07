<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\salmon;

use Override;
use Yii;
use app\models\Salmon2;
use yii\web\NotFoundHttpException;

use function filter_var;

use const FILTER_VALIDATE_INT;

final class ViewAction extends \yii\web\ViewAction
{
    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        $resp = Yii::$app->getResponse();
        $resp->format = 'compact-json';

        $id = filter_var(Yii::$app->getRequest()->get('id'), FILTER_VALIDATE_INT);
        if ($id === false) {
            throw new NotFoundHttpException('Not found');
        }

        if (($model = Salmon2::findOne(['id' => $id])) === null) {
            throw new NotFoundHttpException('Not found');
        }

        return $model->toJsonArray();
    }
}
