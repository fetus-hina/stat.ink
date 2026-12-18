<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\MedalCanonical3;
use app\models\Rule3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<string, MedalCanonical3> $medals
 * @var array<string, Rule3> $rules
 * @var array<string, array<string, int>> $stats
 */

// Empty statement on purpose: without it, PHPStan attaches the @var block above
// to the foreach and the closures in the loop cannot see $this and the others.
; // phpcs:ignore SlevomatCodingStandard.PHP.UselessSemicolon.UselessSemicolon

foreach ($medals as $medalKey => $medal) {
  $medalStats = $stats[$medalKey] ?? null;
  if (($medalStats ?? []) === []) {
    continue;
  }

  $total = $medalStats |> array_values(...) |> array_sum(...);
  if ($total < 1) {
    continue;
  }

  echo Html::tag(
    'tr',
    implode(
      '',
      [
        $this->render('cell-medal', compact('medal')),
        $this->render('cell-data', ['count' => $total]),
        implode(
          '',
          array_map(
            fn (string $ruleKey): string => $this->render('cell-data', [
              'count' => $medalStats[$ruleKey] ?? 0,
            ]),
            array_keys($rules),
          ),
        ),
      ],
    ),
  ) . "\n";
}
