<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\models\Salmon3;
use yii\helpers\Html;

return [
  'label' => Yii::t('app-salmon3', 'Scales'),
  'format' => 'raw',
  'value' => static function (Salmon3 $model): ?string {
    if (
      $model->is_private ||
      $model->gold_scale === null ||
      $model->silver_scale === null ||
      $model->bronze_scale === null ||
      $model->gold_scale + $model->silver_scale + $model->bronze_scale < 1
    ) {
      return null;
    }

    $icons = [
      'gold' => Icon::goldScale(),
      'silver' => Icon::silverScale(),
      'bronze' => Icon::bronzeScale(),
    ];

    $counts = [
      'gold' => $model->gold_scale,
      'silver' => $model->silver_scale,
      'bronze' => $model->bronze_scale,
    ];

    return implode(
      '', // mb_chr(0x2003, 'UTF-8'), // em-space
      array_filter(
        array_map(
          static fn (string $key, int $count): string => Html::tag(
            'span',
            vsprintf('%s %s', [
              $icons[$key],
              Html::encode(Yii::$app->formatter->asInteger($count)),
            ]),
            ['class' => 'mr-2'],
          ),
          array_keys($counts),
          array_values($counts),
        ),
        static fn (mixed $v): bool => !TypeHelper::isBlank($v),
      ),
    );
  },
];
