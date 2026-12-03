<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\Icon;
use app\models\Battle3;

return [
  '-label' => Yii::t('app-show-v3', 'Weapon (Icon)'),
  'contentOptions' => ['class' => 'cell-weapon-icon'],
  'format' => 'raw',
  'headerOptions' => ['class' => 'cell-weapon-icon'],
  'label' => '',
  'value' => static fn (Battle3 $model): string => Icon::s3Weapon($model->weapon) ?? Icon::unknown(),
];
