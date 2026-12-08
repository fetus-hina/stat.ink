<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\SalmonEvent3;
use app\models\SalmonWaterLevel2;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 *
 * @var EventStats $eventStats
 * @var SalmonEvent3|null $event
 * @var User $user
 * @var View $this
 * @var array<int, SalmonWaterLevel2> $tides
 */

$tideStats = $eventStats[$event->id ?? 0] ?? null;
if (($tideStats ?? []) === []) {
  return;
}

$totalWaves = 0;
$totalWavesPerTide = [];
foreach ($eventStats as $row1) {
  foreach ($row1 as $id2 => $row2) {
    $totalWaves += $row2['waves'];
    $totalWavesPerTide[$id2] = ($totalWavesPerTide[$id2] ?? 0) + $row2['waves'];
  }
}

?>
<tr>
  <?= Html::tag(
    'th',
    Html::encode(
      Yii::t('app-salmon-event3', $event->name ?? '(Normal)'),
    ),
    ['class' => $event !== null ? 'text-left' : 'text-center'],
  ) . "\n" ?>
<?php foreach ($tides as $tide) { ?>
<?php $row = $tideStats[$tide->id] ?? null; ?>
  <?= $this->render('event-row/tide', [
    'cleared' => $row['cleared'] ?? null,
    'tideWaves' => $totalWavesPerTide[$tide->id] ?? 0,
    'totalDelivered' => $row['total_delivered'] ?? null,
    'totalQuota' => $row['total_quota'] ?? null,
    'totalWaves' => $totalWaves,
    'waves' => $row['waves'] ?? null,
  ]) . "\n" ?>
<?php } ?>
</tr>
