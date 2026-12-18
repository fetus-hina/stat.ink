<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\ScheduleSpecialStats;
use app\components\widgets\Icon;
use app\models\Special3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<int, Special3> $specials
 * @var array<int, ScheduleSpecialStats> $specialStats
 */

if ($specialStats === []) {
  return;
}

$fmt = Yii::$app->formatter;

?>
<h3><?= Html::encode(Yii::t('app-results', 'Specials')) ?></h3>
<div class="table-responsive">
  <table class="table table-bordered table-condensed table-striped">
    <thead>
      <tr>
        <th class="text-center"><?= Html::encode(Yii::t('app', 'Special')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Jobs')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Clear %')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Avg. Waves')) ?></th>
        <th class="text-center"><?= Icon::goldenEgg() ?></th>
        <th class="text-center"><?= Icon::powerEgg() ?></th>
        <th class="text-center"><?= Icon::s3Rescues() ?></th>
        <th class="text-center"><?= Icon::s3Rescued() ?></th>
        <?= Html::tag('th', Html::encode(Yii::t('app-salmon3', 'Boss')), [
          'class' => 'auto-tooltip text-center',
          'title' => Yii::t('app-salmon3', 'Boss Salmonids'),
        ]) . "\n" ?>
      </tr>
    </thead>
    <tbody>
<?php foreach ($specials as $specialId => $special) { ?>
<?php $row = $specialStats[$specialId] ?? null; ?>
<?php if ($row !== null) { ?>
      <tr>
        <th scope="row">
          <?= Icon::s3Special($special) . "\n" ?>
          <?= Html::encode(Yii::t('app-special3', $special->name)) . "\n" ?>
        </th>
        <td class="text-center"><?= $fmt->asInteger($row->count) ?></td>
        <td class="text-center"><?= $fmt->asPercent($row->clearRate(), 1) ?></td>
        <td class="text-center"><?= $fmt->asDecimal($row->avgWaves, 2) ?></td>
        <td class="text-center"><?= $fmt->asDecimal($row->avgGolden, 2) ?></td>
        <td class="text-center"><?= $fmt->asDecimal($row->avgPower, 0) ?></td>
        <td class="text-center"><?= $fmt->asDecimal($row->avgRescues, 2) ?></td>
        <td class="text-center"><?= $fmt->asDecimal($row->avgRescued, 2) ?></td>
        <td class="text-center"><?= $fmt->asDecimal($row->avgDefeatBoss, 2) ?></td>
      </tr>
<?php } ?>
<?php } ?>
    </tbody>
  </table>
</div>
