<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\Icon;
use app\enums\BattleResultFilter3;
use app\models\Rule3;
use app\models\User;
use app\models\Weapon3;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Rule3 $rule
 * @var User $user
 * @var View $this
 * @var Weapon3|null $weapon
 * @var int $n
 */

echo Html::tag(
  'div',
  vsprintf('%s n=%s', [
    Html::a(
      Icon::search(),
      ['show-v3/user',
        'screen_name' => $user->screen_name,
        'f' => [
          'result' => BattleResultFilter3::WinOrLose->value,
          'rule' => $rule->key,
          'weapon' => $weapon?->key,
        ],
      ],
    ),
    Html::encode(Yii::$app->formatter->asInteger($n)),
  ]),
  [
    'class' => [
      'mb-1',
      'small',
      'text-center',
      'text-muted',
    ],
  ],
);
