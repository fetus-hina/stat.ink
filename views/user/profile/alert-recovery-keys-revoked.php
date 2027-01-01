<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use yii\helpers\Html;

if (TypeHelper::isBlank(Yii::$app->request->get('recovery_keys_revoked'))) {
  return;
}
?>
<div class="alert alert-danger mb-3">
  <?= Html::encode(
    Yii::t('app-user', 'All recovery keys have been revoked because the password was changed.'),
  ) . "\n" ?>
</div>
