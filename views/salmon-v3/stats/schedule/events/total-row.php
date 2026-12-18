<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\EventStats;
use app\models\SalmonWaterLevel2;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var EventStats $eventStats
 * @var User $user
 * @var View $this
 * @var array<int, SalmonWaterLevel2> $tides
 */

$totalWaves = $eventStats->totalWaves();

if ($totalWaves < 1) {
  return;
}

?>
<tr>
  <?= Html::tag(
    'th',
    Html::encode(sprintf('(%s)', Yii::t('app', 'Total'))),
    ['class' => 'text-center'],
  ) . "\n" ?>
<?php foreach ($tides as $tide) { ?>
<?php $total = $eventStats->tideTotal($tide->id); ?>
  <?= $this->render('event-row/tide', [
    'cleared' => $total?->cleared,
    'tideWaves' => $total?->waves,
    'totalDelivered' => $total?->totalDelivered,
    'totalQuota' => $total?->totalQuota,
    'totalWaves' => $totalWaves,
    'waves' => $total?->waves,
  ]) . "\n" ?>
<?php } ?>
</tr>
