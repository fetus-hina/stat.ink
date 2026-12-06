<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Rule3;
use app\models\Season3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 *
 * @var Rule3 $rule
 * @var Season3 $season,
 * @var User $user
 * @var View $this
 */

echo Html::tag(
  'th',
  Html::a(
    Html::tag(
      'span',
      Html::encode(Yii::t('app-rule3', $rule->short_name)),
      ['class' => 'd-none d-md-inline'],
    ),
    ['show-v3/user',
      'screen_name' => $user->screen_name,
      'f' => [
        'lobby' => 'xmatch',
        'rule' => $rule->key,
        'term' => '@' . $season->key,
      ],
    ],
  ),
  [
    'class' => 'text-center',
    'colspan' => '3',
  ],
);
