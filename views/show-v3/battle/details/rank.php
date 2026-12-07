<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\components\widgets\v3\Rank;
use app\models\Battle3;
use app\models\Rank3;
use yii\helpers\Html;

$renderRank = static function (?Rank3 $rank, ?int $splusNum, ?int $pts): string {
  $html = Rank::widget([
    'model' => $rank,
    'splus' => $splusNum,
    'pts' => $pts,
  ]);
  return TypeHelper::nonEmptyStringOrNull($html) ?? Html::encode('?');
};

$renderPointChange = static function (?int $pts): ?string {
  if (($pts ?? 0) === 0) {
    return null;
  }

  return Yii::t('app-battle', '{point}p', [
    'point' => vsprintf('%s%s', [
      $pts < 0 ? '-' : '+',
      Yii::$app->formatter->asInteger((int)abs($pts)),
    ]),
  ]);
};

return [
  'label' => Yii::t('app', 'Rank'),
  'format' => 'raw',
  'value' => static function (Battle3 $model) use ($renderRank, $renderPointChange): ?string {
    $rankBefore = $model->rankBefore;
    $rankAfter = $model->rankAfter;
    $change = $renderPointChange($model->rank_exp_change);
    if ($rankBefore === null && $rankAfter === null) {
      return !TypeHelper::isBlank($change) ? Html::encode($change) : null;
    }

    return implode(' ', [
      $renderRank($rankBefore, $model->rank_before_s_plus, $model->rank_before_exp),
      Icon::arrowRight(),
      $renderRank($rankAfter, $model->rank_after_s_plus, $model->rank_after_exp),
      !TypeHelper::isBlank($change) ? Html::encode("({$change})") : '',
    ]);
  },
];
