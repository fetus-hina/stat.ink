<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal;

use Override;
use Yii;
use app\enums\HttpStatus;
use app\models\Battle;
use app\models\api\internal\PatchBattleForm as Form;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction;

use function is_string;
use function preg_match;

final class PatchBattleAction extends ViewAction
{
    public Battle $battle;

    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';

        Yii::$app->response->format = 'json';

        $req = Yii::$app->request;
        if (!$req->isPatch) {
            throw new MethodNotAllowedHttpException();
        }

        if (Yii::$app->user->isGuest) {
            throw new BadRequestHttpException();
        }

        $id = $req->get('id');
        if (!is_string($id) || preg_match('/^\d+$/', $id) !== 1) {
            throw new BadRequestHttpException();
        }

        if (($battle = Battle::findOne(['id' => (int)$id])) === null) {
            throw new NotFoundHttpException();
        }

        if ($battle->user_id !== Yii::$app->user->getIdentity()?->id) {
            throw new ForbiddenHttpException();
        }

        $this->battle = $battle;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        $form = new Form();
        $form->load(Yii::$app->request->getBodyParamsAsArray(), '');
        if (!$form->validate()) {
            return $this->formatError($form->getErrors());
        }

        $battle = $this->battle;
        foreach ($form->attributes as $key => $value) {
            if ($value !== null) {
                Yii::configure($battle, [$key => $value === '' ? null : $value]);
            }
        }
        if (!$battle->save()) {
            return $this->formatError($battle->getErrors());
        }

        return $battle->toJsonArray();
    }

    /**
     * @param array<string, string[]> $errors
     * @return array{error: array<string, string[]>}
     */
    public function formatError(array $errors, HttpStatus $status = HttpStatus::BadRequest): array
    {
        $resp = Yii::$app->getResponse();
        $resp->format = 'json';
        $resp->statusCode = $status->value;
        return [
            'error' => $errors,
        ];
    }
}
