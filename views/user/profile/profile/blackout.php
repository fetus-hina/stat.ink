<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\BlackoutHintAsset;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var string $conf
 * @var string $id
 */

BlackoutHintAsset::register($this);
?>
<p>
  <?= Html::encode(
    match ($conf) {
      User::BLACKOUT_NOT_BLACKOUT => Yii::t('app-user', 'No black out'),
      User::BLACKOUT_NOT_PRIVATE => Yii::t('app-user', 'Black out except private battle'),
      User::BLACKOUT_NOT_FRIEND => Yii::t('app-user', 'Black out except private battle and teammate on squad battle (tri or quad)'),
      User::BLACKOUT_ALWAYS => Yii::t('app-user', 'Black out other players'),
      default => "({$conf})",
    },
  ) . "\n" ?>
</p>
<div>
  <?= $this->render('blackout/hint', [
    'id' => $id,
    'mode' => $mode ?? null,
  ]) . "\n" ?>
</div>
<?php $this->registerJs(sprintf(
  'updateBlackOutHint(%s,%s);',
  json_encode((string)$conf),
  json_encode('#' . $id),
)) ?>
