<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\OverfishingWave;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\models\SalmonEvent3;
use app\models\SalmonWaterLevel2;
use yii\helpers\Html;
use yii\i18n\Formatter;
use yii\web\View;

/**
 *
 * @var Formatter $fmt
 * @var SalmonEvent3|null $event
 * @var View $this
 * @var list<OverfishingWave> $stats
 * @var array<int, SalmonWaterLevel2> $tides
 * @var string $modalId
 */

if ($stats === []) {
  return;
}

?>
<?php foreach ($stats as $i => $stat) { ?>
<tr>
<?php if ($i === 0) { ?>
  <?= Html::tag(
    'td',
    Html::encode(
      $event !== null
        ? Yii::t('app-salmon-event3', $event->name)
        : Yii::t('app-salmon-overfishing', 'Day Waves'),
    ),
    [
      'rowspan' => (string)count($stats),
      'class' => 'text-center',
    ],
  ) . "\n" ?>
<?php } ?>
  <?= Html::tag(
    'td',
    implode(' ', [
      ($tides[$stat->tideId]->key ?? null)
        |> TypeHelper::string(...)
        |> Icon::s3SalmonTide(...),
      Html::encode(
        Yii::t(
          'app-salmon-tide2',
          TypeHelper::string($tides[$stat->tideId]->name ?? null),
        ),
      ),
    ]),
    ['class' => 'text-center'],
  ) . "\n" ?>
  <?= Html::tag(
    'td',
    implode(' ', [
      Icon::goldenEgg(),
      $fmt->asInteger($stat->goldenEggs),
    ]),
    ['class' => 'text-center'],
  ) . "\n" ?>
</tr>
<?php } ?>
