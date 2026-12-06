<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\enums\BattleResultFilter3;
use app\models\User;
use app\models\Weapon3;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var Weapon3 $model
 */

echo Html::a(
  Yii::t('app-weapon3', $model->name),
  ['show-v3/user',
    'screen_name' => $user->screen_name,
    'f' => [
      'weapon' => $model->key,
      'result' => BattleResultFilter3::WinOrLose->value,
    ],
  ],
  [
    'style' => [
      'max-width' => '4em',
      'word-break' => 'break-all',
    ],
  ],
);
