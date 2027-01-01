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
use app\models\api\v2\salmon\PostForm;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\ViewAction;

use function sprintf;

use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class PostAction extends ViewAction
{
    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->language = 'en-US';
        Yii::$app->timeZone = 'Etc/UTC';
    }

    /**
     * @return array{error: array<string, string[]>}|string
     */
    #[Override]
    public function run(): array|string
    {
        $form = Yii::createObject(PostForm::class);
        $form->load(Yii::$app->request->getBodyParamsAsArray(), '');
        if (($model = $form->save()) === null) {
            return $this->error($form->getErrors(), HttpStatus::BadRequest);
        }

        $resp = Yii::$app->response;
        $resp->format = Response::FORMAT_RAW; // An empty body, not "" in JSON
        if ($form->is_found) {
            $resp->statusCode = HttpStatus::Found->value;
        } else {
            $resp->statusCode = HttpStatus::Created->value;
        }

        $headers = $resp->headers;
        $headers->set(
            'location',
            Url::to(
                ['salmon/view',
                    'screen_name' => $model->user->screen_name,
                    'id' => $model->id,
                ],
                true,
            ),
        );
        $headers->set(
            'x-api-location',
            Url::to(['api-v2-salmon/view', 'id' => $model->id], true),
        );

        return '';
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
            'API/Salmon Error: RemoteAddr=[%s], Data=%s',
            Yii::$app->request->getUserIP(),
            Json::encode(
                ['error' => $errors],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ),
        ));
    }
}
