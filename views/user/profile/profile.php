<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\models\User;
use statink\yii2\jdenticon\Jdenticon;
use statink\yii2\twitter\webintents\TwitterWebIntentsAsset;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\DetailView;

/**
 * @var User $user
 * @var View $this
 */

$f = Yii::$app->formatter;
?>
<?= DetailView::widget([
  'model' => $user,
  'formatter' => $f,
  'options' => [
    'class' => 'table table-striped',
  ],
  'attributes' => [
    [
      'attribute' => 'id',
      'value' => sprintf(
        '#%s (%s)',
        $f->asInteger($user->id),
        $f->asDatetime($user->join_at, 'short'),
      ),
    ],
    [
      'label' => Yii::t('app', 'Icon'),
      'format' => 'raw',
      'value' => static function () use ($user): string {
        $text = null;
        if ($user->userIcon !== null) {
          $icon = Html::img($user->userIcon->url, ['width' => 48, 'height' => 48]);
        } else {
          $icon = Jdenticon::widget([
            'hash' => $user->identiconHash,
            'class' => 'identicon',
            'size' => 48,
          ]);
          $text = Yii::t('app-user', 'Auto (Identicon)');
        }
        return Html::tag(
          'div',
          implode('', [
            Html::tag('span', $icon, ['class' => 'profile-icon']),
            Html::tag('span', Html::encode((string)$text), ['class' => 'profile-icon-text']),
            Html::a(
              implode('', [
                Html::tag('span', '', ['class' => 'far fa-image']),
                Html::encode(Yii::t('app-user', 'Change Icon')),
              ]),
              ['edit-icon'],
              ['class' => 'btn btn-default'],
            ),
          ]),
          ['class' => 'profile-icon-container'],
        );
      },
    ],
    [
      'attribute' => 'name',
    ],
    [
      'attribute' => 'screen_name',
      'label' => Yii::t('app', 'Screen Name'),
      'format' => 'raw',
      'value' => static fn (): string => implode(' ', [
        Html::tag('code', Html::encode($user->screen_name)),
        Html::a(
          implode('', [
            Html::tag('span', '', ['class' => 'fas fa-redo']),
            Html::encode(Yii::t('app-user', 'Change Screen Name')),
          ]),
          ['edit-screen-name'],
          ['class' => 'btn btn-default'],
        ),
      ]),
    ],
    [
      'attribute' => 'password',
      'format' => 'raw',
      'value' => static function () use ($user): string {
        if (!$user->hasPassword()) {
          return implode(' ', [
            Html::encode(Yii::t('app-user', '(Disabled. Sign in with your passkey.)')),
            Html::a(
              implode('', [
                Html::tag('span', '', ['class' => 'fas fa-redo']),
                Html::encode(Yii::t('app-user', 'Set Password')),
              ]),
              ['edit-password'],
              ['class' => 'btn btn-default'],
            ),
          ]);
        }

        return implode(' ', array_filter([
          Html::tag('code', Html::encode(str_repeat('*', 10))),
          Html::a(
            implode('', [
              Html::tag('span', '', ['class' => 'fas fa-redo']),
              Html::encode(Yii::t('app-user', 'Change Password')),
            ]),
            ['edit-password'],
            ['class' => 'btn btn-default'],
          ),
          $user->canDisablePassword()
            ? Html::a(
              Html::encode(Yii::t('app-user', 'Disable Password')),
              ['disable-password'],
              ['class' => 'btn btn-default'],
            )
            : null,
        ], static fn (mixed $v): bool => !TypeHelper::isBlank($v)));
      },
    ],
    [
      'label' => Yii::t('app-passkey', 'Passkeys'),
      'format' => 'raw',
      'value' => static function () use ($user): string {
        $count = (int)$user->getUserPasskeys()->count();
        $parts = [];
        $parts[] = Html::encode(
          Yii::t(
            'app-passkey',
            '{n, plural, =0{No passkeys registered} one{# passkey registered} other{# passkeys registered}}',
            ['n' => $count],
          ),
        );
        $parts[] = Html::a(
          implode(' ', [
            Icon::passkey(),
            Html::encode(
              $count > 0
                ? Yii::t('app-passkey', 'Manage')
                : Yii::t('app-passkey', 'Register'),
            ),
          ]),
          ['user/passkey'],
          ['class' => 'btn btn-default'],
        );
        return implode(' ', $parts);
      },
    ],
    [
      'attribute' => 'api_key',
      'format' => 'raw',
      'value' => $this->render('profile/apikey', ['user' => $user]),
    ],
    [
      'attribute' => 'email',
      'format' => 'raw',
      'value' => $this->render('profile/email', ['user' => $user]),
    ],
    [
      'attribute' => 'hide_data_on_toppage',
      'value' => match ((bool)$user->hide_data_on_toppage) {
        false => Yii::t('app-user', 'Show your data on the top page'),
        true => Yii::t('app-user', 'Hide your data on the top page'),
      },
    ],
    [
      'label' => implode(' ', [
        Icon::splatoon1(),
        Icon::splatoon2(),
        Yii::t('app-user', 'Black out other players (images)'),
      ]),
      'format' => 'raw',
      'value' => $this->render('profile/blackout', [
        'conf' => $user->blackoutMode,
        'id' => 'blackout-info',
      ]),
    ],
    [
      'label' => implode(' ', [
        Icon::splatoon2(),
        Yii::t('app-user', 'Black out other players (details)'),
      ]),
      'format' => 'raw',
      'value' => $this->render('profile/blackout', [
        'conf' => $user->blackoutListMode,
        'id' => 'blackout-info2',
        'mode' => 'splatoon2',
      ]),
    ],
    [
      'label' => implode(' ', [
        Icon::splatoon2(),
        Yii::t('app-user', "Link from other user's results"),
      ]),
      'value' => Yii::t('app-user', $user->linkMode->name),
    ],
    [
      'label' => implode(' ', [
        Icon::splatoon1(),
        Yii::t('app-user', 'Region (used for Splatfest)'),
      ]),
      'value' => Yii::t('app-region', $user->region->name),
    ],
    [
      'label' => implode(' ', [
        Icon::splatoon1(),
        Yii::t('app-user', 'Language (used for OStatus)'),
      ]),
      'value' => Html::encode(implode(' / ', [
        $user->defaultLanguage->name,
        $user->defaultLanguage->name_en,
      ])),
    ],
    [
      'attribute' => 'nnid',
      'visible' => (trim((string)$user->nnid) !== ''),
    ],
    [
      'attribute' => 'sw_friend_code',
      'visible' => (trim((string)$user->sw_friend_code) !== ''),
      'value' => static function () use ($user): string {
        $id = trim((string)$user->sw_friend_code);
        return implode('-', [
          'SW',
          substr($id, 0, 4),
          substr($id, 4, 4),
          substr($id, 8, 4),
        ]);
      },
    ],
    [
      'attribute' => 'twitter',
      'visible' => (trim((string)$user->twitter) !== ''),
      'format' => 'raw',
      'value' => function () use ($user): string {
        TwitterWebIntentsAsset::register($this);
        return Html::a(
          implode(' ', [
            Icon::twitter(),
            '@' . Html::encode($user->twitter ?? ''),
          ]),
          'https://twitter.com/intent/user?' . http_build_query([
            'screen_name' => $user->twitter,
          ]),
        );
      },
    ],
    [
      'attribute' => 'ikanakama2',
      'visible' => (trim((string)$user->ikanakama2) !== ''),
      'format' => 'raw',
      'value' => static fn (): string => Html::a(
        '#' . Html::encode((string)$user->ikanakama2),
        sprintf('https://ikanakama.ink/users/%s', rawurlencode((string)$user->ikanakama2)),
      ),
    ],
    [
      'label' => implode(' ', [
        Icon::splatoon1(),
        Yii::t('app-user', 'Capture Environment'),
      ]),
      'attribute' => 'env.text',
      'format' => 'ntext',
    ],
  ],
]) ?>
<?php
$this->registerCss(<<<'CSS'
tbody th{width:10em}
.profile-icon-container{display:flex;flex-direction:row;flex-wrap:wrap;align-items:baseline}
.profile-icon{align-self:center;display:inline-block;border:1px solid #ccc;border-radius:4px;background-color:#fff;margin-right:1ex;line-height:1px}
.profile-icon-text{margin-right:1ex}
CSS);
$this->registerJs(<<<'JS'
(function($){
  "use strict";
  $('#apikey-button').click(function () {
    $(this).hide();
    $('#apikey').show();
  });
})(jQuery);
JS);
?>
