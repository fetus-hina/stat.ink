<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\BadgeAction;
use app\components\widgets\Icon;
use app\models\SalmonKing3;
use app\models\UserBadge3KingSalmonid;
use yii\web\View;

/**
 * @var BadgeAction::ORDER_* $order
 * @var SalmonKing3[] $kings
 * @var View $this
 * @var array<string, UserBadge3KingSalmonid> $badgeKings
 * @var array<string, int> $badgeAdjust
 * @var bool $isEditing
 */

// reorder $kings for display
if ($order === BadgeAction::ORDER_NUMBER) {
  usort(
    $kings,
    static function (SalmonKing3 $a, SalmonKing3 $b) use ($badgeAdjust, $badgeKings): int {
      $aCount = array_sum([
        $badgeKings[$a->key]->count ?? 0,
        $badgeAdjust["salmon-king-{$a->key}"] ?? 0,
      ]);
      $bCount = array_sum([
        $badgeKings[$b->key]->count ?? 0,
        $badgeAdjust["salmon-king-{$b->key}"] ?? 0,
      ]);

      return $bCount <=> $aCount ?: $a->id <=> $b->id;
    },
  );
}

echo $this->render('includes/group-header', ['label' => Yii::t('app-salmon3', 'King Salmonid')]);
foreach ($kings as $king) {
  $key = 'salmon-king-' . $king->key;
  echo $this->render('includes/row', [
    'isEditing' => $isEditing,
    'itemKey' => $key,
    'icon' => Icon::s3BossSalmonid($king, '2em'),
    'iconFormat' => 'raw',
    'label' => Yii::t('app-salmon-boss3', $king->name),
    'value' => $badgeKings[$king->key]->count ?? null,
    'adjust' => $badgeAdjust[$key] ?? 0,
    'badgePath' => 'salmonids/' . $king->key,
    'steps' => match ($king->key) {
      'rengo' => [
        [0,    1, 0, 1],
        [1, null, 1, 1],
      ],
      default => [
        [   0,   10, 0, 1],
        [  10,  100, 1, 2],
        [ 100, 1000, 2, 3],
        [1000, null, 3, 3],
      ],
    },
  ]);
}
