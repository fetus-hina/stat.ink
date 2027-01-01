<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\PasskeyLoginNavbarAsset;
use app\components\helpers\AppParams;
use app\components\widgets\Icon;
use app\components\widgets\UserIcon;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;
use yii\web\YiiAsset;

/**
 * @var View $this
 */

$user = Yii::$app->user->getIdentity();
$discordEnabled = AppParams::discord()->enabled;
$googleEnabled = AppParams::google()->enabled;
$twitterEnabled = AppParams::twitter()->enabled;

if ($user === null) {
    PasskeyLoginNavbarAsset::register($this);
    $this->registerJs(
        sprintf(
            'window.__navbarPasskeyLoginConfig = %s;',
            Json::encode([
                'urls' => [
                    'start' => Url::to(['user/passkey-login-start']),
                    'finish' => Url::to(['user/passkey-login-finish']),
                    'redirect' => Url::to(['user/profile']),
                    'login' => Url::to(['user/login']),
                ],
                'csrfParam' => Yii::$app->request->csrfParam,
                'csrfToken' => Yii::$app->request->csrfToken,
            ]),
        ),
        View::POS_HEAD,
    );
} else {
    // Sends the logout link by POST
    YiiAsset::register($this);
}

?>
<?= Html::a(
  implode(' ', [
    $user !== null
      ? UserIcon::widget([
        'user' => $user,
        'options' => [
          'style' => [
            'width' => 'auto',
            'height' => '1em',
            'background-color' => '#fff',
          ],
        ],
      ])
      : Icon::user(),
    $user !== null
      ? Html::encode($user->name)
      : Html::encode(Yii::t('app-layouts', 'Guest')),
    ' ',
    Html::tag('span', '', ['class' => 'caret']),
  ]),
  '#',
  [
    'aria-expanded' => 'false',
    'aria-haspopup' => 'true',
    'class' => 'dropdown-toggle',
    'data' => ['toggle' => 'dropdown'],
    'role' => 'button',
  ],
) . "\n" ?>
<?= Html::tag('ul', implode('', array_merge(
  $user !== null
    ? [
      Html::tag('li', Html::a(
        implode(' ', [
          Icon::user(),
          Html::encode(Yii::t('app-site', 'Your Battles')),
        ]),
        ['/show-user/profile', 'screen_name' => $user->screen_name],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Html::tag('span', '┣', ['class' => 'fa']),
          Html::encode(Yii::t('app', 'Splatoon 3')),
        ]),
        ['/show-v3/user', 'screen_name' => $user->screen_name],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Html::tag('span', '┃', ['class' => 'fa']),
          Html::tag('span', '┗', ['class' => 'fa']),
          Html::encode(Yii::t('app-salmon2', 'Salmon Run')),
        ]),
        ['salmon-v3/index', 'screen_name' => $user->screen_name],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Html::tag('span', '┣', ['class' => 'fa']),
          Html::encode(Yii::t('app', 'Splatoon 2')),
        ]),
        ['/show-v2/user', 'screen_name' => $user->screen_name],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Html::tag('span', '┃', ['class' => 'fa']),
          Html::tag('span', '┗', ['class' => 'fa']),
          Html::encode(Yii::t('app-salmon2', 'Salmon Run')),
        ]),
        ['salmon/index', 'screen_name' => $user->screen_name],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Html::tag('span', '┗', ['class' => 'fa']),
          Html::encode(Yii::t('app', 'Splatoon')),
        ]),
        ['/show/user', 'screen_name' => $user->screen_name],
      )),
      Html::tag('li', Html::a(
        implode(' ', [
          Icon::config(),
          Html::encode(Yii::t('app-user', 'Profile and Settings')),
        ]),
        ['/user/profile'],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Icon::loginHistory(),
          Html::encode(Yii::t('app-user', 'Login History')),
        ]),
        ['/user/login-history'],
      )),
      Html::tag('li', '', ['class' => 'divider']),
      Html::tag('li', Html::a(
        implode(' ', [
          Icon::logout(),
          Html::encode(Yii::t('app-layouts', 'Logout')),
        ]),
        ['/user/logout'],
        ['data' => ['method' => 'post']],
      )),
    ]
    : [
      Html::tag('li', Html::a(
        implode(' ', [
          Icon::login(),
          Html::encode(Yii::t('app', 'Login')),
        ]),
        ['/user/login'],
      )),
      Html::tag('li', Html::a(
        implode('', [
          Html::tag(
            'span',
            ($discordEnabled || $googleEnabled || $twitterEnabled) ? '┣' : '┗',
            ['class' => 'fa'],
          ),
          Icon::passkey(),
          ' ',
          Html::encode(Yii::t('app-passkey', 'Log in with Passkey')),
        ]),
        '#',
        ['id' => 'navbar-passkey-login'],
      )),
      $discordEnabled
        ? Html::tag('li', Html::a(
          implode('', [
            Html::tag('span', ($googleEnabled || $twitterEnabled) ? '┣' : '┗', ['class' => 'fa']),
            Icon::discord(),
            ' ',
            Html::encode(Yii::t('app-user', 'Log in with Discord')),
          ]),
          ['/user/login-with-discord'],
        ))
        : '',
      $googleEnabled
        ? Html::tag('li', Html::a(
          implode('', [
            Html::tag('span', $twitterEnabled ? '┣' : '┗', ['class' => 'fa']),
            Icon::google(),
            ' ',
            Html::encode(Yii::t('app-user', 'Log in with Google')),
          ]),
          ['/user/login-with-google'],
        ))
        : '',
      $twitterEnabled
        ? Html::tag('li', Html::a(
          implode('', [
            Html::tag('span', '┗', ['class' => 'fa']),
            Icon::twitter(),
            ' ',
            Html::encode(Yii::t('app-user', 'Log in with Twitter')),
          ]),
          ['/user/login-with-twitter'],
        ))
        : '',
      Html::tag('li', Html::a(
        implode(' ', [
          Icon::userAdd(),
          Html::encode(Yii::t('app-user', 'Register')),
        ]),
        ['/user/register'],
      )),
    ],
  [
    Html::tag('li', '', ['class' => 'divider']),
    Html::tag('li', implode('', [
      Html::a(
        implode(' ', [
          Icon::colorScheme(),
          Html::encode(Yii::t('app', 'Color Scheme')),
        ]),
        '#color-scheme-dialog',
        [
          'data-toggle' => 'modal',
          'aria-haspopup' => 'true',
        ],
      ),
    ]), ['class' => 'dropdown-submenu']),
    Html::tag('li', Html::a(
      implode('', [
        Html::tag('span', '', ['class' => 'far']),
        Html::encode(Yii::t('app-layouts', 'Use full width of the screen')),
      ]),
      '#',
      ['id' => 'toggle-use-fluid'],
    )),
  ],
)), ['class' => 'dropdown-menu']) ?>
