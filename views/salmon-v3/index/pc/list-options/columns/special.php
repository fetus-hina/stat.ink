<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Salmon3;

return [
  'contentOptions' => ['class' => 'cell-special'],
  'headerOptions' => ['class' => 'cell-special'],
  'label' => Yii::t('app', 'Special'),
  'value' => static function (Salmon3 $model): ?string {
    $players = $model->salmonPlayer3s;
    if ($players === []) {
      return null;
    }

    $player = array_shift($players);

    if (($special = $player->special) === null) {
      return null;
    }

    return Yii::t('app-special3', $special->name);
  },
];
