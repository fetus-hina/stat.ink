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
use app\models\api\v2\PostSalmonStatsForm;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\UnauthorizedHttpException;
use yii\web\ViewAction;

use function sprintf;

use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class PostStatsAction extends ViewAction
{
    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';
    }

    /**
     * @return array{error: array<string, string[]>}|null
     */
    #[Override]
    public function run(): ?array
    {
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Unauthorized');
        }

        $form = Yii::createObject(PostSalmonStatsForm::class);
        $form->load(Yii::$app->request->getBodyParamsAsArray(), '');
        if (!$form->validate()) {
            return $this->error($form->getErrors(), HttpStatus::BadRequest);
        }

        if (($prev = $form->findPreviousStats()) !== null) {
            $resp = Yii::$app->response;
            $resp->statusCode = HttpStatus::Found->value;
            $newId = $prev->id;
        } else {
            if (!$form->save()) {
                return $this->error($form->getErrors(), HttpStatus::InternalServerError);
            }

            $resp = Yii::$app->response;
            $resp->statusCode = HttpStatus::Created->value;
            $newId = $form->created_id;
        }

        $resp->headers->set(
            'location',
            Url::to(['api-v2-salmon/view-stats', 'id' => $newId], true),
        );
        return null;
    }

    /**
     * @param array<string, string[]> $errors
     * @return array{error: array<string, string[]>}
     */
    private function error(array $errors, HttpStatus $status): array
    {
        $this->logError($errors);
        return $this->formatError($errors, $status);
    }

    /**
     * @param array<string, string[]> $errors
     * @return array{error: array<string, string[]>}
     */
    private function formatError(array $errors, HttpStatus $status): array
    {
        $resp = Yii::$app->getResponse();
        $resp->format = 'json';
        $resp->statusCode = $status->value;
        return [
            'error' => $errors,
        ];
    }

    /**
     * @param array<string, string[]> $errors
     */
    private function logError(array $errors): void
    {
        Yii::warning(sprintf(
            'API/SalmonStat Error: RemoteAddr=[%s], Data=%s',
            Yii::$app->request->getUserIP(),
            Json::encode(
                ['error' => $errors],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ),
        ));
    }
}
