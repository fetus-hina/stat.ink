<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\DateTimeHelper;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var int $battles
 * @var int $seconds
 */

if ($battles > 0) {
  $average = (int)round($seconds / $battles);
  echo Html::tag(
    'p',
    Yii::t('app', 'Avg. game in {time}', [
      'time' => DateTimeHelper::formatMinutesSeconds($average),
    ]),
    [
      'class' => 'small mt-2 mb-0 omit',
    ],
  );
}
