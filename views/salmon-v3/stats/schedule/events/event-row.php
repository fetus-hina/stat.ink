<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\EventStats;
use app\models\SalmonEvent3;
use app\models\SalmonWaterLevel2;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var EventStats $eventStats
 * @var SalmonEvent3|null $event
 * @var User $user
 * @var View $this
 * @var array<int, SalmonWaterLevel2> $tides
 */

$tideStats = $eventStats->forEvent($event?->id);
if ($tideStats === []) {
  return;
}

$totalWaves = $eventStats->totalWaves();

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
    'cleared' => $row?->cleared,
    'tideWaves' => $eventStats->tideTotal($tide->id)->waves ?? 0,
    'totalDelivered' => $row?->totalDelivered,
    'totalQuota' => $row?->totalQuota,
    'totalWaves' => $totalWaves,
    'waves' => $row?->waves,
  ]) . "\n" ?>
<?php } ?>
</tr>
