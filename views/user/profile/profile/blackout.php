<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\BlackoutHintAsset;
use app\enums\BlackoutMode;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var string $conf
 * @var string $id
 */

BlackoutHintAsset::register($this);

$blackoutMode = BlackoutMode::tryFrom((string)$conf);
?>
<p>
  <?= Html::encode(
    match (true) {
      $blackoutMode === null => "({$conf})",
      // The details of Splatoon 2 battles name the not-friend setting differently from the images
      ($mode ?? null) === 'splatoon2' => $blackoutMode->listLabel(),
      default => $blackoutMode->imageLabel(),
    },
  ) . "\n" ?>
</p>
<div>
  <?= $this->render('blackout/hint', [
    'id' => $id,
    'mode' => $mode ?? null,
  ]) . "\n" ?>
</div>
<?php $this->registerJs(sprintf(
  'updateBlackOutHint(%s,%s);',
  json_encode((string)$conf),
  json_encode('#' . $id),
)) ?>
