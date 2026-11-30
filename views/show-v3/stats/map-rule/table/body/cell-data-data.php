<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Map3;
use app\models\Rule3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Map3 $map
 * @var Rule3 $rule
 * @var User $user
 * @var View $this
 * @var array<string, mixed> $stats
 */

echo Html::tag(
  'div',
  implode('', [
    $this->render('cell-data/n', array_merge(compact('map', 'rule', 'user'), ['n' => TypeHelper::intOrNull($stats['battles'] ?? null) ?? 0])),
    $this->render('cell-data/kd', compact('stats')),
  ]),
  ['class' => 'mb-2'],
);
