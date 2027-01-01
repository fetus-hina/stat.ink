<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\battle;

use Override;
use Throwable;
use Yii;
use app\components\helpers\ImageConverter;
use app\components\helpers\TypeHelper;
use app\components\jobs\SlackJob;
use app\components\web\ServiceUnavailableHttpException;
use app\enums\HttpStatus;
use app\models\Battle2;
use app\models\api\v2\PostBattleForm;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\UploadedFile;
use yii\web\ViewAction as BaseAction;

use function array_merge;
use function base64_encode;
use function file_get_contents;
use function is_string;
use function json_encode;
use function json_last_error_msg;
use function sprintf;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class CreateAction extends BaseAction
{
    /**
     * @return array<string, mixed>|Response
     */
    #[Override]
    public function run(): array|Response
    {
        $request = Yii::$app->request;
        $form = new PostBattleForm();
        $form->load($request->getBodyParamsAsArray(), '');
        foreach (['image_judge', 'image_result', 'image_gear'] as $key) {
            if (TypeHelper::isBlank($form->$key)) {
                $form->$key = UploadedFile::getInstanceByName($key);
            }
        }
        if (!$form->validate()) {
            $this->logError(array_merge(
                $form->getErrors(),
                ['req' => base64_encode($request->getRawBody())],
            ));
            return $this->formatError($form->getErrors(), HttpStatus::BadRequest);
        }

        // テストモード用
        if ($form->isTest) {
            $resp = Yii::$app->getResponse();
            $resp->format = 'json';
            $resp->statusCode = HttpStatus::Ok->value;
            return [
                'validate' => true,
            ];
        }

        if (($userLock = $form->acquireLock()) === false) {
            throw new ServiceUnavailableHttpException();
        }

        // 重複登録チェックして重複していれば前のレコードを返す
        if (($battle = $form->getSameBattle()) !== null) {
            return $this->created($battle, true);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $battle = $this->saveData($form);
            if (!$battle instanceof Battle2) {
                $transaction->rollBack();
                return $battle;
            }
            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();
            $this->logError([
                'system' => [ $e->getMessage() ],
                'stackTrace' => $e->getTraceAsString(),
            ]);
            // The message can hold the SQL and the values of a database error; it is kept in the log only
            return $this->formatError([
                'system' => [ Yii::t('app-api', 'Could not save {0}', ['battle']) ],
            ], HttpStatus::InternalServerError);
        }
        unset($userLock);

        // 保存時間の読み込みのために再読込する
        $battle->refresh();

        // バックグラウンドジョブの登録
        // (Slack への push のタスク登録など)
        $this->registerBackgroundJob($battle);

        return $this->created($battle);
    }

    /**
     * @return Battle2|array{error: array<string, mixed>}
     */
    private function saveData(PostBattleForm $form): Battle2|array
    {
        $battle = $form->toBattle();
        if (!$battle->isMeaningful) {
            $this->logError([
                'system' => [ Yii::t('app-api', 'Please send meaningful data.') ],
            ]);
            return $this->formatError([
                'system' => [ Yii::t('app-api', 'Please send meaningful data.') ],
            ], HttpStatus::BadRequest);
        }
        if (!$battle->save()) {
            $this->logError([
                'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle']) ],
                'system_' => $battle->getErrors(),
            ]);
            return $this->formatError([
                'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle']) ],
                'system_' => $battle->getErrors(),
            ], HttpStatus::InternalServerError);
        }
        if (($events = $form->toEvents($battle)) !== null) {
            if (!$events->save()) {
                $this->logError([
                    'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle_events']) ],
                    'system_' => $events->getErrors(),
                ]);
                return $this->formatError([
                    'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle_events']) ],
                    'system_' => $events->getErrors(),
                ], HttpStatus::InternalServerError);
            }
        }
        if (($json = $form->toSplatnetJson($battle)) !== null) {
            if (!$json->save()) {
                $this->logError([
                    'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle2_splatnet']) ],
                    'system_' => $json->getErrors(),
                ]);
                return $this->formatError([
                    'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle2_splatnet']) ],
                    'system_' => $json->getErrors(),
                ], HttpStatus::InternalServerError);
            }
        }
        foreach ($form->toDeathReasons($battle) as $reason) {
            if (!$reason->save()) {
                $this->logError([
                    'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle_death_reason']) ],
                    'system_' => $reason->getErrors(),
                ]);
                return $this->formatError([
                    'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['battle_death_reason']) ],
                    'system_' => $reason->getErrors(),
                ], HttpStatus::InternalServerError);
            }
        }
        foreach ($form->toPlayers($battle) as $player) {
            if (!$player->save()) {
                $this->logError([
                    'system' => [ 'Could not save to database: battle_player' ],
                    'system_' => $player->getErrors(),
                ]);
                return $this->formatError([
                    'system' => [ 'Could not save to database: battle_player' ],
                    'system_' => $player->getErrors(),
                ], HttpStatus::InternalServerError);
            }
        }
        $imageOutputDir = Yii::getAlias('@webroot/images');
        if (($image = $form->toImageJudge($battle)) !== null) {
            $binary = is_string($form->image_judge)
                ? $form->image_judge
                : file_get_contents(TypeHelper::instanceOf($form->image_judge, UploadedFile::class)->tempName, false);
            if (
                !ImageConverter::convert(
                    $binary,
                    $imageOutputDir . '/' . $image->filename,
                    false,
                    null, // disable image-archive
                )
            ) {
                $this->logError([
                    'system' => [
                        Yii::t('app-api', 'Could not convert "{0}" image.', ['judge']),
                    ],
                ]);
                return $this->formatError([
                    'system' => [
                        Yii::t('app-api', 'Could not convert "{0}" image.', ['judge']),
                    ],
                ], HttpStatus::InternalServerError);
            }
            if (!$image->save()) {
                $this->logError([
                    'system' => [
                        Yii::t('app-api', 'Could not save {0}', ['battle_image(judge)']),
                    ],
                ]);
                return $this->formatError([
                    'system' => [
                        Yii::t('app-api', 'Could not save {0}', ['battle_image(judge)']),
                    ],
                ], HttpStatus::InternalServerError);
            }
        }
        if (($image = $form->toImageResult($battle)) !== null) {
            $binary = is_string($form->image_result)
                ? $form->image_result
                : file_get_contents(TypeHelper::instanceOf($form->image_result, UploadedFile::class)->tempName, false);

            $blackoutList = [];
            // if ((1 <= $form->rank_in_team && $form->rank_in_team <= 4) &&
            //         ($form->result === 'win' || $form->result === 'lose') &&
            //         ($form->lobby != '')
            // ) {
            //     $user = Yii::$app->getUser()->getIdentity();
            //     $blackoutList = \app\components\helpers\Blackout::getBlackoutTargetList(
            //         $form->lobby,
            //         $user->blackoutMode,
            //         (($form->result === 'win') ? 0 : 4) + $form->rank_in_team
            //     );
            // }

            if (
                !ImageConverter::convert(
                    $binary,
                    $imageOutputDir . '/' . $image->filename,
                    $blackoutList,
                    null, // disable image-archive
                )
            ) {
                $this->logError([
                    'system' => [
                        Yii::t('app-api', 'Could not convert "{0}" image.', ['result']),
                    ],
                ]);
                return $this->formatError([
                    'system' => [
                        Yii::t('app-api', 'Could not convert "{0}" image.', ['result']),
                    ],
                ], HttpStatus::InternalServerError);
            }
            if (!$image->save()) {
                $this->logError([
                    'system' => [
                        Yii::t('app-api', 'Could not save {0}', ['battle_image(result)']),
                    ],
                ]);
                return $this->formatError([
                    'system' => [
                        Yii::t('app-api', 'Could not save {0}', ['battle_image(result)']),
                    ],
                ], HttpStatus::InternalServerError);
            }
        }
        if (($image = $form->toImageGear($battle)) !== null) {
            $binary = is_string($form->image_gear)
                ? $form->image_gear
                : file_get_contents(TypeHelper::instanceOf($form->image_gear, UploadedFile::class)->tempName, false);
            if (
                !ImageConverter::convert(
                    $binary,
                    $imageOutputDir . '/' . $image->filename,
                    [],
                    null, // disable image-archive
                )
            ) {
                $this->logError([
                    'system' => [
                        Yii::t('app-api', 'Could not convert "{0}" image.', ['gear']),
                    ],
                ]);
                return $this->formatError([
                    'system' => [
                        Yii::t('app-api', 'Could not convert "{0}" image.', ['gear']),
                    ],
                ], HttpStatus::InternalServerError);
            }
            if (!$image->save()) {
                $this->logError([
                    'system' => [
                        Yii::t('app-api', 'Could not save {0}', ['battle_image(gear)']),
                    ],
                ]);
                return $this->formatError([
                    'system' => [
                        Yii::t('app-api', 'Could not save {0}', ['battle_image(gear)']),
                    ],
                ], HttpStatus::InternalServerError);
            }
        }

        return $battle;
    }

    private function registerBackgroundJob(Battle2 $battle): void
    {
        $user = $battle->user;

        // Slack 投稿
        if ($user->isSlackIntegrated) {
            Yii::$app->queue
                ->priority(SlackJob::getJobPriority())
                ->push(new SlackJob([
                    'hostInfo' => Yii::$app->getRequest()->getHostInfo(),
                    'version' => 2,
                    'battle' => $battle->id,
                ]));
        }
    }

    /**
     * @param array<string, mixed> $errors
     * @return array{error: array<string, mixed>}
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
     * @param array<string, mixed> $errors
     */
    private function logError(array $errors): void
    {
        $output = json_encode(
            ['error' => $errors],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );
        $text = sprintf(
            'API/Battle Error: RemoteAddr=[%s], Data=%s',
            Yii::$app->request->getUserIP(),
            // Logging must not fail on the way to the error response
            $output !== false ? $output : sprintf('(json_encode failed: %s)', json_last_error_msg()),
        );
        if (isset($errors['system'])) {
            Yii::error($text);
        } else {
            Yii::warning($text);
        }
    }

    private function created(Battle2 $battle, bool $found = false): Response
    {
        $resp = Yii::$app->getResponse();
        $header = $resp->getHeaders();
        $resp->statusCode = HttpStatus::Created->value;
        $resp->format = 'raw';
        $resp->data = '';
        $header->set('Location', Url::to([
            '/show-v2/battle',
            'screen_name' => $battle->user->screen_name,
            'battle' => $battle->id,
        ], true));
        $header->set('X-Api-Location', Url::to(['/api-v2-battle/view', 'id' => $battle->id], true));
        $header->set('X-User-Screen-Name', $battle->user->screen_name);
        $header->set('X-Battle-ID', (string)$battle->id);
        if ($found) {
            $resp->statusCode = HttpStatus::Found->value;
        }
        return $resp;
    }
}
