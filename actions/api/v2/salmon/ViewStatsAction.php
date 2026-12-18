<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\salmon;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\SalmonStats2;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UnauthorizedHttpException;
use yii\web\ViewAction;

use function filter_var;

use const FILTER_VALIDATE_INT;
use const SORT_DESC;

final class ViewStatsAction extends ViewAction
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
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Unauthorized');
        }

        $query = SalmonStats2::find()
            ->andWhere(['user_id' => Yii::$app->user->id])
            ->orderBy(['as_of' => SORT_DESC])
            ->limit(1);

        $id = Yii::$app->request->get('id');
        if (!TypeHelper::isBlank($id)) {
            $intId = filter_var($id, FILTER_VALIDATE_INT);
            if ($intId === false) {
                throw new BadRequestHttpException('Bad Request: id');
            }

            $query->andWhere(['id' => $intId]);
        }

        if (($model = $query->one()) === null) {
            throw new NotFoundHttpException('Not Found');
        }

        $resp = Yii::$app->response;
        $resp->format = 'compact-json';
        return $model->toJsonArray();
    }
}
