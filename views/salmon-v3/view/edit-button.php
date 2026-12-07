<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\v3\BattleDeleteWidget;
use app\models\Salmon3;
use app\models\User;
use yii\bootstrap\Html;
use yii\web\View;

/**
 * @var Salmon3 $model
 * @var User $user
 * @var View $this
 */

$currentUser = Yii::$app->user->identity;
if ($currentUser !== null && (int)$currentUser->id === (int)$user->id) {
  echo Html::tag(
    'div',
    implode('', [
      BattleDeleteWidget::widget(['model' => $model]),
    ]),
    ['class' => 'text-right'],
  );
}
