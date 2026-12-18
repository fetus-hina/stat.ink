<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Battle3;
use yii\helpers\Html;

return [
  'label' => Yii::t('app-results', 'Specials'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): ?string {
    if ($model->special === null) {
      return null;
    }

    $weapon = $model->weapon;
    if ($weapon !== null) {
      $special = $weapon->special;
      if ($special !== null) {
        return vsprintf('%s (%s)', [
          Html::encode(Yii::$app->formatter->asInteger($model->special)),
          Html::encode(Yii::t('app-special3', $special->name)),
        ]);
      }
    }

    return Html::encode(Yii::$app->formatter->asInteger($model->special));
  },
];
