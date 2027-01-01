<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\battle;

use Yii;
use app\models\Battle2;
use yii\base\Action;
use yii\web\NotFoundHttpException;

use function is_string;
use function preg_match;

final class ViewAction extends Action
{
    /**
     * @return array<string, mixed>
     */
    public function run(mixed $id, ?string $format = null): array
    {
        if (!is_string($id) || preg_match('/^\d+$/', $id) !== 1) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
        $model = Battle2::find()
            ->withFreshness()
            ->andWhere(['battle2.id' => $id])
            ->limit(1)
            ->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
        $res = Yii::$app->response;
        $res->format = $format === 'pretty' ? 'json' : 'compact-json';
        return $model->toJsonArray();
    }
}
