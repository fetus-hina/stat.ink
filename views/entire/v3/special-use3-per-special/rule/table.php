<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Special3;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Special3 $special
 * @var View $this
 * @var array<int, array{battles: int, wins: int}> $data
 */

if (!$data) {
  return;
}

$fmt = Yii::$app->formatter;
$maxUses = $data |> array_keys(...) |> max(...);
$maxSamples = max(array_map(static fn (array $v): int => $v['battles'], $data));

?>
<?= Html::beginTag(
  'table',
  [
    'class' => [
      'table',
      'table-bordered',
      'table-striped',
    ],
  ],
) . "\n" ?>
  <thead>
    <tr>
      <th class="text-center"><?= Html::encode(Yii::t('app', 'Times')) ?></th>
      <th class="text-center"><?= Html::encode(Yii::t('app-results', 'Win %')) ?></th>
      <th colspan="2" class="text-center"><?= Html::encode(Yii::t('app-statistics', 'Samples')) ?></th>
    </tr>
  </thead>
  <tbody>
<?php foreach (range(0, $maxUses) as $uses) { ?>
    <?= Html::tag(
      'tr',
      implode('', [
        Html::tag(
          'th',
          Html::encode($fmt->asInteger($uses)),
          ['class' => 'text-center', 'scope' => 'row'],
        ),
        $this->render('table/col-winpct', ['data' => $data[$uses] ?? null]),
        $this->render('table/col-samples', [
          'data' => $data[$uses] ?? null,
          'maxSamples' => $maxSamples,
        ]),
      ]),
    ) . "\n" ?>
<?php } ?>
  </tbody>
</table>
