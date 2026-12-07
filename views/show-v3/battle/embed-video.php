<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\components\widgets\EmbedVideo;
use app\models\Battle3;
use yii\web\View;

/**
 * @var Battle3 $model
 * @var View $this
 */

if (!TypeHelper::isBlank($model->link_url) && EmbedVideo::isSupported($model->link_url)) {
  $this->registerCss('.video{margin-bottom:15px}');
  echo EmbedVideo::widget(['url' => $model->link_url]);
}
