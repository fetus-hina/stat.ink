<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Battle3;
use yii\bootstrap\Html;

return [
  'label' => Yii::t('app', 'User Agent'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): ?string {
    if ($model->agent === null) {
      return null;
    }

    return implode(' / ', [
      !TypeHelper::isBlank($model->agent->productUrl)
        ? Html::a(
          Html::encode($model->agent->name),
          $model->agent->productUrl,
          [
            'target' => '_blank',
            'rel' => 'nofollow noopener',
          ],
        )
        : Html::encode($model->agent->name),
      !TypeHelper::isBlank($model->agent->versionUrl)
        ? Html::a(
          Html::encode($model->agent->version),
          $model->agent->versionUrl,
          [
            'target' => '_blank',
            'rel' => 'nofollow',
          ],
        )
        : Html::encode($model->agent->version),
    ]);
  },
];
