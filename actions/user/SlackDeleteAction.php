<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\db\DeleteResult;
use app\models\Slack;
use app\models\SlackDeleteForm;
use yii\web\BadRequestHttpException;
use yii\web\ViewAction as BaseAction;

final class SlackDeleteAction extends BaseAction
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        $ident = Yii::$app->user->getIdentity();
        if ($ident === null) {
            throw new BadRequestHttpException('Bad Request');
        }

        $req = Yii::$app->request;
        $form = SlackDeleteForm::validateData([
            'id' => $req->post('id'),
        ]);
        if ($form->hasErrors()) {
            throw new BadRequestHttpException('Bad Request');
        }

        $model = Slack::findOne([
            'id' => $form->id,
            'user_id' => $ident->id,
        ]);
        if ($model === null) {
            throw new BadRequestHttpException('Bad Request');
        }

        $resp = Yii::$app->response;
        $resp->format = 'json';
        return [
            'result' => DeleteResult::isDeleted($model->delete()),
        ];
    }
}
