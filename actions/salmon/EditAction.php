<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon;

use Yii;
use app\components\helpers\TypeHelper;
use app\components\web\HttpErrorTrait;
use app\models\Salmon2;
use app\models\Salmon2DeleteForm;
use yii\base\Action;
use yii\web\Controller;
use yii\web\Response;

final class EditAction extends Action
{
    use HttpErrorTrait;

    public function run(string $screen_name, int $id): string|Response
    {
        $controller = TypeHelper::instanceOf($this->controller, Controller::class);
        $model = Salmon2::findOne([
            'id' => $id,
        ]);
        if ($model === null) {
            self::error404();
        }
        if ($model->user->screen_name !== $screen_name) {
            return $controller->redirect(
                ['salmon/view',
                    'id' => $model->id,
                    'screen_name' => $model->user->screen_name,
                ],
            );
        }
        if (!$model->isEditable) {
            self::error403();
        }

        return $controller->render('edit', [
            'model' => $model,
            'deleteForm' => Yii::createObject(Salmon2DeleteForm::class),
        ]);
    }
}
