<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\AppParams;
use app\components\widgets\Icon;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 */

$configured = AppParams::google()->enabled;
if (!$configured) {
  echo Html::tag(
    'tr',
    implode('', [
      Html::tag(
        'th',
        implode(' ', [
          Icon::google(),
          Yii::t('app', 'Google'),
        ]),
      ),
      Html::tag(
        'td',
        Html::encode(Yii::t('app-user', 'Not configured.')),
      ),
    ]),
  );
  return;
}

?>
<tr>
  <?= Html::tag(
    'th',
    implode(' ', [
      Icon::google(),
      Html::encode(Yii::t('app', 'Google')),
    ]),
  ) . "\n" ?>
  <?= Html::tag(
    'td',
    $user->loginWithGoogle !== null
      ? $this->render('google/integrated', compact('user'))
      : $this->render('google/disabled', compact('user')),
  ) . "\n" ?>
</tr>
