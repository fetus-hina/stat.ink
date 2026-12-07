<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\BlackoutHintAsset;
use app\enums\BlackoutMode;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * @var BlackoutMode $conf the setting that applies
 * @var View $this
 * @var string $id
 * @var string|null $mode "splatoon2" for the setting of the details of Splatoon 2 battles
 */

BlackoutHintAsset::register($this);
?>
<p>
  <?= Html::encode(
    // The details of Splatoon 2 battles name the not-friend setting differently from the images
    ($mode ?? null) === 'splatoon2' ? $conf->listLabel() : $conf->imageLabel(),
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
  Json::encode($conf->value),
  Json::encode('#' . $id),
)) ?>
