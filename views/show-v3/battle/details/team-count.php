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
  'label' => Yii::t('app-battle', 'Final Count'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): ?string {
    if ($model->our_team_count !== null && $model->their_team_count !== null) {
      $ourCount = (int)$model->our_team_count;
      $theirCount = (int)$model->their_team_count;
      if ($ourCount > 0 || $theirCount > 0) {
        $ourDrawPct = round($ourCount * 100 / ($ourCount + $theirCount) * 100) / 100;
        return Html::tag(
          'div',
          implode('', [
            Html::tag(
              'div',
              Html::encode(Yii::$app->formatter->asInteger($ourCount)),
              [
                'class' => ['progress-bar', 'progress-bar-info'],
                'style' => array_merge(
                  ['width' => sprintf('%.2f%%', $ourDrawPct)],
                  !TypeHelper::isBlank($model->our_team_color)
                    ? ['background-color' => "#{$model->our_team_color}"]
                    : [],
                ),
              ],
            ),
            Html::tag(
              'div',
              Html::encode(Yii::$app->formatter->asInteger($theirCount)),
              [
                'class' => ['progress-bar', 'progress-bar-danger'],
                'style' => array_merge(
                  ['width' => sprintf('%.2f%%', 100 - $ourDrawPct)],
                  !TypeHelper::isBlank($model->their_team_color)
                    ? ['background-color' => "#{$model->their_team_color}"]
                    : [],
                ),
              ],
            ),
          ]),
          ['class' => 'progress', 'style' => 'width:100%;max-width:400px'],
        );
      }
    }
    return null;
  },
];
