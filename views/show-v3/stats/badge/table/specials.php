<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\BadgeAction;
use app\components\widgets\Icon;
use app\models\Special3;
use app\models\UserBadge3Special;
use yii\web\View;

/**
 * @var BadgeAction::ORDER_* $order
 * @var Special3[] $specials
 * @var View $this
 * @var array<string, UserBadge3Special> $badgeSpecials
 * @var array<string, int> $badgeAdjust
 * @var bool $isEditing
 */

// reorder $specials for display
if ($order === BadgeAction::ORDER_NUMBER) {
  usort(
    $specials,
    static function (Special3 $a, Special3 $b) use ($badgeAdjust, $badgeSpecials): int {
      $aCount = array_sum([
        $badgeSpecials[$a->key]->count ?? 0,
        $badgeAdjust["special-{$a->key}"] ?? 0,
      ]);
      $bCount = array_sum([
        $badgeSpecials[$b->key]->count ?? 0,
        $badgeAdjust["special-{$b->key}"] ?? 0,
      ]);

      return $bCount <=> $aCount ?: $a->rank <=> $b->rank;
    },
  );
}

echo $this->render('includes/group-header', ['label' => Yii::t('app', 'Special')]);
foreach ($specials as $special) {
  $key = 'special-' . $special->key;
  echo $this->render('includes/row', [
    'isEditing' => $isEditing,
    'itemKey' => $key,
    'iconFormat' => 'raw',
    'icon' => Icon::s3Special($special, '2em'),
    'label' => Yii::t('app-special3', $special->name),
    'value' => $badgeSpecials[$special->key]->count ?? null,
    'adjust' => $badgeAdjust[$key] ?? 0,
    'badgePath' => 'specials/' . $special->key,
    'steps' => [
      [   0,   30, 0, 1],
      [  30,  180, 1, 2],
      [ 180, 1200, 2, 3],
      [1200, null, 3, 3],
    ],
  ]);
}
