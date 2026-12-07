<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\salmon;

use Override;
use Yii;
use app\models\api\v2\PostSalmonStatsForm;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\UnauthorizedHttpException;
use yii\web\ViewAction;

use function is_array;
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
        $params = Yii::$app->request->post();
        $form->load(is_array($params) ? $params : [], '');
        if (!$form->validate()) {
            return $this->error($form->getErrors(), 400);
        }

        if (($prev = $form->findPreviousStats()) !== null) {
            $resp = Yii::$app->response;
            $resp->statusCode = 302;
            $resp->statusText = 'Found';
            $newId = $prev->id;
        } else {
            if (!$form->save()) {
                return $this->error($form->getErrors(), 500);
            }

            $resp = Yii::$app->response;
            $resp->statusCode = 201;
            $resp->statusText = 'Created';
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
    private function error(array $errors, int $code): array
    {
        $this->logError($errors);
        return $this->formatError($errors, $code);
    }

    /**
     * @param array<string, string[]> $errors
     * @return array{error: array<string, string[]>}
     */
    private function formatError(array $errors, int $code): array
    {
        $resp = Yii::$app->getResponse();
        $resp->format = 'json';
        $resp->statusCode = $code;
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
