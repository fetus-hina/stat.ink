<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v3\salmon;

use Override;
use Yii;
use app\actions\api\v3\traits\ApiInitializerTrait;
use app\components\formatters\api\v3\SalmonApiFormatter;
use app\components\jobs\S3ImgGenPrefetchJob;
use app\components\jobs\SalmonPlayedWith3Job;
use app\enums\S3ImgGenPrefetchType;
use app\models\Salmon3;
use app\models\api\v3\PostSalmonForm;
use yii\base\Action;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function is_array;
use function rawurlencode;
use function vsprintf;

final class PostSalmonAction extends Action
{
    use ApiInitializerTrait;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->apiInit();
    }

    public function run(): Response
    {
        $form = Yii::createObject(PostSalmonForm::class);
        $params = Yii::$app->request->getBodyParams();
        $form->load(is_array($params) ? $params : [], '');

        $battle = $form->save();
        if ($battle === null) {
            return $this->formatError($form->getFirstErrors(), 400);
        } elseif ($battle === true) {
            return $this->formatError(null, 200); // validation OK
        }

        // 保存時間の読み込みのために再読込する
        $uuid = $battle->uuid;
        $battle = Salmon3::find()
            ->with([
                'salmonBossAppearance3s.boss',
                'salmonPlayer3s.salmonPlayerWeapon3s.weapon',
                'salmonPlayer3s.salmonPlayerWeapon3s.weapon.salmonWeapon3Aliases',
                'salmonPlayer3s.special',
                'salmonPlayer3s.species',
                'salmonPlayer3s.splashtagTitle',
                'salmonPlayer3s.uniform',
                'salmonPlayer3s.uniform.salmonUniform3Aliases',
                'salmonWave3s.event',
                'salmonWave3s.salmonSpecialUse3s.special',
                'salmonWave3s.tide',
                'variables',
            ])
            ->andWhere(['uuid' => $uuid])
            ->limit(1)
            ->one();
        if ($battle === null) {
            throw new ServerErrorHttpException('Could not load the saved job');
        }

        // バックグラウンドジョブの登録
        // (Slack への push のタスク登録など)
        $this->registerBackgroundJob($battle);

        return $this->created($battle);
    }

    private function created(Salmon3 $battle): Response
    {
        $resp = Yii::$app->response;
        $resp->statusCode = 201;
        $resp->headers->fromArray([
            'Location' => Url::to(
                ['/salmon-v3/view',
                    'screen_name' => $battle->user->screen_name,
                    'battle' => $battle->uuid,
                ],
                true,
            ),
            'X-Api-Location' => Url::to(
                vsprintf('@web/api/v3/salmon/%s', [
                    rawurlencode($battle->uuid),
                ]),
                true,
            ),
            'X-User-Screen-Name' => $battle->user->screen_name,
            'X-Battle-ID' => $battle->uuid,
        ]);
        $resp->data = SalmonApiFormatter::toJson($battle, true, false);
        return $resp;
    }

    /**
     * @param array<string, string>|null $errors
     */
    private function formatError(?array $errors, int $code): Response
    {
        $resp = Yii::$app->response;
        $resp->statusCode = $code;
        $resp->data = ['error' => $errors];
        return $resp;
    }

    private function registerBackgroundJob(Salmon3 $battle): void
    {
        $user = $battle->user;

        // 一緒に遊んだプレイヤー
        SalmonPlayedWith3Job::pushQueue($user, $battle);

        // Slack 投稿
        // if ($user->isSlackIntegrated) {
        //     Yii::$app->queue
        //         ->priority(SlackJob::getJobPriority())
        //         ->push(new SlackJob([
        //             'hostInfo' => Yii::$app->getRequest()->getHostInfo(),
        //             'version' => 3,
        //             'battle' => $battle->id,
        //         ]));
        // }

        // Prefetch s3-img-gen
        if (
            !$user->hide_data_on_toppage &&
            ArrayHelper::getValue(Yii::$app->params, 'useS3ImgGen') === true &&
            false // disable for now
        ) {
            Yii::$app->queue
                ->priority(S3ImgGenPrefetchJob::getJobPriority())
                ->push(
                    new S3ImgGenPrefetchJob([
                        'type' => S3ImgGenPrefetchType::Salmon->value,
                        'uuid' => $battle->uuid,
                    ]),
                );
        }
    }
}
