<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\PlayerStats;
use app\components\widgets\Icon;
use yii\helpers\Html;
use yii\web\View;

/**
 *
 * @var list<PlayerStats> $playerStats
 * @var View $this
 */

if ($playerStats === []) {
  return;
}

$fmt = Yii::$app->formatter;

?>
<h3><?= Html::encode(Yii::t('app-salmon3', 'People You Played With')) ?></h3>
<div class="table-responsive">
  <table class="table table-bordered table-condensed table-striped mb-0">
    <thead>
      <tr>
        <th class="text-center" rowspan="2"><?= Html::encode(Yii::t('app', 'Name')) ?></th>
        <th class="text-center" rowspan="2"><?= Html::encode(Yii::t('app-salmon2', 'Jobs')) ?></th>
        <th class="text-center" rowspan="2"><?= Html::encode(Yii::t('app-salmon2', 'Clear %')) ?></th>
        <th class="text-center" rowspan="2"><?= Html::encode(Yii::t('app-salmon2', 'Waves')) ?></th>
        <th class="text-center" colspan="2"><?= Html::encode(Yii::t('app-salmon2', 'Hazard Level')) ?></th>
        <th class="text-center" colspan="2">
          <?= Icon::goldenEgg() . "\n" ?>
          <?= Html::encode(Yii::t('app-salmon3', 'Team Total')) . "\n" ?>
        </th>
        <th class="text-center" colspan="2">
          <?= Icon::goldenEgg() . "\n" ?>
          <?= Html::encode(Yii::t('app-salmon3', 'Personal')) . "\n" ?>
        </th>
        <th class="text-center" rowspan="2"><?= Icon::s3Rescues() ?></th>
        <th class="text-center" rowspan="2"><?= Icon::s3Rescued() ?></th>
        <th class="text-center" rowspan="2"><?= Html::encode(Yii::t('app-salmon3', 'Boss')) ?></th>
      </tr>
      <tr>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Cleared')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Played')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Max.')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-statistics', 'Avg.')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Max.')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-statistics', 'Avg.')) ?></th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($playerStats as $row) { ?>
      <tr>
        <th scope="row"><?=
          Html::tag(
            'span',
            Html::encode($row->name),
            [
              'class' => 'auto-tooltip',
              'title' => sprintf('%s #%s', $row->name, $row->number),
            ],
          )
        ?></th>
        <td class="text-center"><?= Html::encode($fmt->asInteger($row->jobs)) ?></td>
        <td class="text-center"><?=
          Html::encode($fmt->asPercent($row->clearRate(), 1))
        ?></td>
        <td class="text-center"><?=
          Html::encode($fmt->asDecimal($row->wavesPerJob(), 2))
        ?></td>
        <td class="text-center"><?=
          Html::encode(
            $row->clearDangerRate === null
              ? ''
              : $fmt->asPercent((int)$row->clearDangerRate / 100, 0),
          )
        ?></td>
        <td class="text-center"><?=
          Html::encode(
            $row->maxDangerRate === null
              ? ''
              : $fmt->asPercent((int)$row->maxDangerRate / 100, 0),
          )
        ?></td>
        <td class="text-center"><?= Html::encode($fmt->asInteger($row->maxGoldenResult)) ?></td>
        <td class="text-center"><?= Html::encode($fmt->asDecimal($row->avgGoldenResult, 1)) ?></td>
        <td class="text-center"><?= Html::encode($fmt->asInteger($row->maxGolden)) ?></td>
        <td class="text-center"><?= Html::encode($fmt->asDecimal($row->avgGolden, 1)) ?></td>
        <td class="text-center"><?= Html::encode($fmt->asDecimal($row->avgRescue, 1)) ?></td>
        <td class="text-center"><?= Html::encode($fmt->asDecimal($row->avgRescued, 1)) ?></td>
        <td class="text-center"><?= Html::encode($fmt->asDecimal($row->avgBoss, 1)) ?></td>
      </tr>
<?php } ?>
    </tbody>
  </table>
</div>
