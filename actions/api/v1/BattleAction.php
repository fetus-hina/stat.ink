<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v1;

use Override;
use Throwable;
use Yii;
use app\components\helpers\Blackout;
use app\components\helpers\ImageConverter;
use app\components\helpers\TypeHelper;
use app\components\jobs\SlackJob;
use app\components\web\ServiceUnavailableHttpException;
use app\enums\HttpStatus;
use app\models\Agent;
use app\models\ApiV1BattleListForm;
use app\models\Battle;
use app\models\BattleDeathReason;
use app\models\BattlePlayer;
use app\models\api\v1\DeleteBattleForm;
use app\models\api\v1\PatchBattleForm;
use app\models\api\v1\PostBattleForm;
use yii\web\MethodNotAllowedHttpException;
use yii\web\ServerErrorHttpException;
use yii\web\UploadedFile;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function array_merge;
use function array_shift;
use function base64_encode;
use function file_get_contents;
use function is_array;
use function is_string;
use function json_encode;
use function json_last_error_msg;
use function sprintf;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class BattleAction extends BaseAction
{
    /**
     * @return array<mixed>|null
     */
    #[Override]
    public function run(): ?array
    {
        $request = Yii::$app->request;
        if ($request->isDelete) {
            return $this->runDelete();
        } elseif ($request->isPatch) {
            return $this->runPatch();
        } elseif ($request->isPost) {
            return $this->runPost();
        } elseif ($request->isGet || $request->isHead) {
            return $this->runGet();
        } else {
            throw new MethodNotAllowedHttpException();
        }
    }

    /**
     * @return array<mixed>|null
     */
    private function runGet(): ?array
    {
        $request = Yii::$app->request;
        $model = ApiV1BattleListForm::validateData(
            [
                'id' => $request->get('id'),
                'screen_name' => $request->get('screen_name'),
                'count' => $request->get('count'),
                'newer_than' => $request->get('newer_than'),
                'older_than' => $request->get('older_than'),
            ],
        );
        if (!$model->validate()) {
            return $this->formatError($model->getErrors(), HttpStatus::BadRequest);
        }

        $query = Battle::find()
            ->innerJoinWith('user')
            ->with([
                'agent',
                'agentGameVersion',
                'battleDeathReasons',
                'battleDeathReasons.reason',
                'battleDeathReasons.reason.type',
                'battleEvents',
                'battleImageGear',
                'battleImageJudge',
                'battleImageResult',
                'sortedBattlePlayers',
                'sortedBattlePlayers.rank',
                'sortedBattlePlayers.weapon',
                'bonus',
                'env',
                'festTitle',
                'festTitle.festTitleGenders',
                'festTitleAfter',
                'festTitleAfter.festTitleGenders',
                'gender',
                'lobby',
                'map',
                'rank',
                'rank.group',
                'rankAfter',
                'rankAfter.group',
                'rule',
                'rule.mode',
                'splatoonVersion',
                'user',
                'user.env',
                'user.userStat',
                'weapon',
                'weapon.special',
                'weapon.subweapon',
                'weapon.type',
            ])
            ->orderBy('{{battle}}.[[id]] DESC')
            ->limit((int)$model->count);

        foreach (['headgear', 'clothing', 'shoes'] as $gearKey) {
            $query->with([
                "{$gearKey}",
                "{$gearKey}.primaryAbility",
                "{$gearKey}.gear",
                "{$gearKey}.gear.brand",
                "{$gearKey}.gear.brand.strength",
                "{$gearKey}.gear.brand.weakness",
                "{$gearKey}.secondaries",
                "{$gearKey}.secondaries.ability",
                "{$gearKey}.secondaries.ability",
            ]);
        }

        if (!TypeHelper::isBlank($model->id)) {
            $query->andWhere(['{{battle}}.[[id]]' => $model->id]);
        }
        if (!TypeHelper::isBlank($model->screen_name)) {
            $query->andWhere(['{{user}}.[[screen_name]]' => $model->screen_name]);
        }
        if ($model->newer_than > 0) {
            $query->andWhere(['>', '{{battle}}.[[id]]', $model->newer_than]);
        }
        if ($model->older_than > 0) {
            $query->andWhere(['<', '{{battle}}.[[id]]', $model->older_than]);
        }

        $list = $query->all();
        if (!TypeHelper::isBlank($model->id)) {
            return $list !== [] ? $this->runGetImpl(array_shift($list)) : null;
        }

        $resp = Yii::$app->getResponse();
        $resp->format = 'json';
        return array_map(
            static fn ($model): array => $model->toJsonArray(),
            $list,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function runPost(): array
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
            // validate のみなら既に validate は完了しているので適当なレスポンスボディを返して終わり
            if ($form->test === 'validate') {
                $resp = Yii::$app->getResponse();
                $resp->format = 'json';
                $resp->statusCode = HttpStatus::Ok->value;
                return [
                    'validate' => true,
                ];
            }

            // dry_run
            // 整形用のダミーデータを準備
            $battle = $form->toBattle();
            $battle->validate();

            $deathReasons = [];
            foreach ($form->toDeathReasons($battle) as $reason) {
                $deathReasons[] = $reason;
            }
            $players = [];
            foreach ($form->toPlayers($battle) as $player) {
                $players[] = $player;
            }
            $agent = null;
            if (!TypeHelper::isBlank($form->agent) || !TypeHelper::isBlank($form->agent_version)) {
                $agent = new Agent();
                $agent->name = TypeHelper::stringOrNull($form->agent) ?? '';
                $agent->version = TypeHelper::stringOrNull($form->agent_version) ?? '';
            }
            return $this->runGetImpl2(
                $battle,
                $deathReasons,
                $players,
                $agent,
            );
        }

        if (($userLock = $form->acquireLock()) === false) {
            throw new ServiceUnavailableHttpException();
        }

        // 重複登録チェックして重複していれば前のレコードを返す
        if (($battle = $form->getSameBattle()) !== null) {
            return $this->runGetImpl($battle);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $battle = $this->saveData($form);
            if (!$battle instanceof Battle) {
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
        $battle = Battle::findOne(['id' => $battle->id]);
        if ($battle === null) {
            throw new ServerErrorHttpException('Could not load the saved battle');
        }

        // バックグラウンドジョブの登録
        // (Slack への push のタスク登録など)
        $this->registerBackgroundJob($battle);

        return $this->runGetImpl($battle);
    }

    /**
     * @return Battle|array{error: array<string, mixed>}
     */
    private function saveData(PostBattleForm $form): Battle|array
    {
        if (($user = $form->getUser()) === null) {
            throw new ServerErrorHttpException();
        }

        $battle = $form->toBattle();
        if (!$battle->isMeaningful) {
            $this->logError([
                'system' => [ Yii::t('app-api', 'Please send meaningful data.') ],
            ]);
            return $this->formatError([
                'system' => [ Yii::t('app-api', 'Please send meaningful data.') ],
            ], HttpStatus::BadRequest);
        }
        if (!TypeHelper::isBlank($form->agent) || !TypeHelper::isBlank($form->agent_version)) {
            $agent = Agent::findOne([
                'name' => TypeHelper::stringOrNull($form->agent) ?? '',
                'version' => TypeHelper::stringOrNull($form->agent_version) ?? '',
            ]);
            if ($agent === null) {
                $agent = new Agent();
                $agent->name = TypeHelper::stringOrNull($form->agent) ?? '';
                $agent->version = TypeHelper::stringOrNull($form->agent_version) ?? '';
                if (!$agent->save()) {
                    $this->logError([
                        'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['agent']) ],
                        'system_' => $agent->getErrors(),
                    ]);
                    return $this->formatError([
                        'system' => [ Yii::t('app-api', 'Could not save to database: {0}', ['agent']) ],
                        'system_' => $agent->getErrors(),
                    ], HttpStatus::InternalServerError);
                }
            }
            $battle->agent_id = $agent->id;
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
            if (
                (1 <= $form->rank_in_team
                && $form->rank_in_team <= 4)
                    && ($form->result === 'win'
                    || $form->result === 'lose')
                    && (!TypeHelper::isBlank($form->lobby))
            ) {
                $blackoutList = Blackout::getBlackoutTargetList(
                    $form->lobby,
                    $user->blackoutMode,
                    ($form->result === 'win' ? 0 : 4) + (TypeHelper::intOrNull($form->rank_in_team) ?? 0),
                );
            }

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

    /**
     * @return array<string, mixed>
     */
    private function runDelete(): array
    {
        $request = Yii::$app->request;
        $form = new DeleteBattleForm();
        $form->load($request->getBodyParamsAsArray(), '');
        if (!$form->validate()) {
            return $this->formatError($form->getErrors(), HttpStatus::BadRequest);
        }

        // テストモード用
        // validate のみなら既に validate は完了しているので適当なレスポンスボディを返して終わり
        if ($form->test === 'validate') {
            $resp = Yii::$app->getResponse();
            $resp->format = 'json';
            $resp->statusCode = HttpStatus::Ok->value;
            return [
                'validate' => true,
            ];
        }

        if (!$form->save()) {
            return $this->formatError($form->getErrors(), HttpStatus::BadRequest);
        }

        $resp = Yii::$app->getResponse();
        $resp->format = 'json';
        $resp->statusCode = HttpStatus::Ok->value;
        return [
            'deleted' => $form->deletedIdList,
            'not-deleted' => $form->errorIdList,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function runPatch(): array
    {
        $request = Yii::$app->request;
        $form = new PatchBattleForm();
        $form->load($request->getBodyParamsAsArray(), '');
        if (!$form->validate()) {
            return $this->formatError($form->getErrors(), HttpStatus::BadRequest);
        }

        // テストモード用
        // validate のみなら既に validate は完了しているので適当なレスポンスボディを返して終わり
        if ($form->test === 'validate') {
            $resp = Yii::$app->getResponse();
            $resp->format = 'json';
            $resp->statusCode = HttpStatus::Ok->value;
            return [
                'validate' => true,
            ];
        }

        return $this->runGetImpl($form->save());
    }

    /**
     * @return array<string, mixed>
     */
    private function runGetImpl(Battle $battle): array
    {
        return $this->runGetImpl2(
            $battle,
            BattleDeathReason::find()
                ->andWhere(['battle_id' => $battle->id])
                ->with(['reason', 'reason.type'])
                ->all(),
            $battle->sortedBattlePlayers,
            $battle->agent,
        );
    }

    /**
     * @param BattleDeathReason[] $deathReasons
     * @param BattlePlayer[]|null $players
     * @return array<string, mixed>
     */
    private function runGetImpl2(
        Battle $battle,
        array $deathReasons,
        ?array $players = null,
        ?Agent $agent = null,
    ): array {
        $ret = $battle->toJsonArray();
        $ret['death_reasons'] = array_map(
            static fn ($model): array => $model->toJsonArray(),
            $deathReasons,
        );
        $ret['players'] = is_array($players) && $players !== []
            ? array_map(
                static fn ($model): array => $model->toJsonArray(),
                $players,
            )
            : null;
        $agentJson = is_array($ret['agent'] ?? null) ? $ret['agent'] : [];
        $agentJson['name'] = $agent !== null ? $agent->name : null;
        $agentJson['version'] = $agent !== null ? $agent->version : null;
        $ret['agent'] = $agentJson;

        $resp = Yii::$app->getResponse();
        $resp->format = 'json';
        return $ret;
    }

    private function registerBackgroundJob(Battle $battle): void
    {
        $user = $battle->user;

        // Slack 投稿
        if ($user->isSlackIntegrated) {
            Yii::$app->queue->push(new SlackJob([
                'hostInfo' => Yii::$app->getRequest()->getHostInfo(),
                'version' => 1,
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
}
