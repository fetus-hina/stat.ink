<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\PasskeyAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\enums\CoseAlgorithm;
use app\models\User;
use app\models\UserPasskey;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/**
 * @var User $user
 * @var UserPasskey[] $passkeys
 * @var View $this
 * @var array<string, array{name: string, mime_type: ?string, base64_data: ?string}> $aaguidInfo
 */

$title = Yii::t('app-passkey', 'Passkeys');
$this->title = implode(' | ', [
    Yii::$app->name,
    $title,
]);

PasskeyAsset::register($this);

$this->registerJs(sprintf(
    'window.__passkeyConfig = %s;',
    Json::encode([
        'urls' => [
            'start' => Url::to(['user/passkey-register-start']),
            'finish' => Url::to(['user/passkey-register-finish']),
            'delete' => Url::to(['user/passkey-delete']),
        ],
        'csrfParam' => Yii::$app->request->csrfParam,
        'csrfToken' => Yii::$app->request->csrfToken,
        'messages' => [
            'unsupported' => Yii::t('app-passkey', 'Your browser does not support passkeys.'),
            'registerFailed' => Yii::t('app-passkey', 'Failed to register passkey.'),
            'confirmDelete' => Yii::t('app-passkey', 'Are you sure you want to delete this passkey?'),
        ],
    ]),
), View::POS_HEAD);

// The last passkey cannot be deleted while the password is disabled
$isLastRequired = !$user->canDeletePasskey();

$transportsOf = static function (UserPasskey $p): array {
    $v = $p->transports->getValue();
    return is_array($v)
        ? array_map(static fn (mixed $transport): string => TypeHelper::stringOrEmpty($transport), $v)
        : [];
};
?>
<div class="container">
  <h1><?= Html::encode($title) ?></h1>

  <p>
    <?= Html::encode(Yii::t(
      'app-passkey',
      'Passkeys let you sign in without a password using your device\'s screen lock, a security key, or a cloud-synced credential.',
    )) . "\n" ?>
  </p>

  <div id="passkey-unsupported-alert" class="alert alert-warning" style="display:none">
    <?= Html::encode(Yii::t('app-passkey', 'Your browser does not support passkeys.')) . "\n" ?>
  </div>

  <h2><?= Html::encode(Yii::t('app-passkey', 'Registered Passkeys')) ?></h2>
  <?php if ($isLastRequired) : ?>
    <p id="passkey-last-required-note" class="text-muted">
      <?= Html::encode(Yii::t(
        'app-passkey',
        'You cannot delete your last passkey while your password is disabled.',
      )) . "\n" ?>
    </p>
  <?php endif ?>
  <?php if ($passkeys === []) : ?>
    <p class="text-muted">
      <?= Html::encode(Yii::t('app-passkey', 'No passkeys registered yet.')) . "\n" ?>
    </p>
  <?php else : ?>
    <div class="table-responsive">
      <table class="table table-striped">
        <thead>
          <tr>
            <th></th>
            <th><?= Html::encode(Yii::t('app-passkey', 'Nickname')) ?></th>
            <th><?= Html::encode(Yii::t('app-passkey', 'Transports')) ?></th>
            <th><?= Html::encode(Yii::t('app-passkey', 'Strength')) ?></th>
            <th><?= Html::encode(Yii::t('app-passkey', 'Created At')) ?></th>
            <th><?= Html::encode(Yii::t('app-passkey', 'Last Used At')) ?></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php
          $fmt = Yii::$app->formatter;
          foreach ($passkeys as $passkey) :
            $info = $aaguidInfo[$passkey->aaguid] ?? null;
          ?>
            <tr>
              <td>
                <?php if ($info !== null && $info['mime_type'] !== null && $info['base64_data'] !== null) : ?>
                  <?= Html::img(
                    sprintf('data:%s;base64,%s', $info['mime_type'], $info['base64_data']),
                    [
                      'class' => 'auto-tooltip',
                      'title' => $info['name'],
                      'alt' => '',
                      'style' => 'height:2em;width:auto',
                    ],
                  ) . "\n" ?>
                <?php endif ?>
              </td>
              <td><?= Html::encode($passkey->nickname) ?></td>
              <td><?= Html::encode(implode(', ', $transportsOf($passkey))) ?></td>
              <td>
                <?= Html::tag(
                  'span',
                  Html::encode($passkey->strength->label()),
                  [
                    'class' => ['label', $passkey->strength->labelClass(), 'auto-tooltip'],
                    'title' => CoseAlgorithm::tryFrom($passkey->algorithm)?->displayName()
                      ?? Yii::t('app-passkey', 'Unknown algorithm'),
                  ],
                ) . "\n" ?>
              </td>
              <td><?= Html::encode($fmt->asDatetime($passkey->created_at, 'medium')) ?></td>
              <td>
                <?= Html::encode(
                  $passkey->last_used_at !== null
                    ? $fmt->asDatetime($passkey->last_used_at, 'medium')
                    : Yii::t('app-passkey', '(never)'),
                ) . "\n" ?>
              </td>
              <td>
                <?php if ($isLastRequired) : ?>
                  <?= Html::tag(
                    'button',
                    Html::encode(Yii::t('app-passkey', 'Delete')),
                    [
                      'type' => 'button',
                      'class' => 'btn btn-danger btn-sm',
                      'disabled' => true,
                      'aria-describedby' => 'passkey-last-required-note',
                    ],
                  ) . "\n" ?>
                <?php else : ?>
                  <?= Html::tag(
                    'button',
                    Html::encode(Yii::t('app-passkey', 'Delete')),
                    [
                      'type' => 'button',
                      'class' => 'passkey-delete btn btn-danger btn-sm',
                      'data' => ['id' => $passkey->id],
                    ],
                  ) . "\n" ?>
                <?php endif ?>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php endif ?>
  <hr>
  <h2><?= Html::encode(Yii::t('app-passkey', 'Register New Passkey')) ?></h2>
  <div class="form-group">
    <label for="passkey-nickname">
      <?= Html::encode(Yii::t('app-passkey', 'Nickname')) ?>
      <small class="text-muted">(<?= Html::encode(Yii::t('app-passkey', 'optional')) ?>)</small>
    </label>
    <?= Html::textInput('nickname', '', [
      'id' => 'passkey-nickname',
      'class' => 'form-control',
      'maxlength' => 64,
      'placeholder' => Yii::t('app-passkey', 'e.g., "iPhone Face ID"'),
    ]) . "\n" ?>
    <p class="help-block">
      <?= Html::encode(Yii::t(
        'app-passkey',
        'If left blank, a default name will be set automatically.',
      )) . "\n" ?>
    </p>
  </div>
  <?= Html::tag(
    'button',
    implode(' ', [
      Icon::addSomething(),
      Html::encode(Yii::t('app-passkey', 'Register')),
    ]),
    [
      'type' => 'button',
      'id' => 'passkey-register-button',
      'class' => 'btn btn-block btn-lg btn-primary',
    ],
  ) . "\n" ?>

  <div id="passkey-message" class="mt-3" role="alert" style="display:none"></div>
  <hr>
  <div style="margin-top:30px">
    <?= Html::a(
      Html::encode(Yii::t('app-passkey', 'Back')),
      ['user/profile'],
      ['class' => 'btn btn-block btn-lg btn-default'],
    ) . "\n" ?>
  </div>
</div>
