<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\AppLinkAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\models\User;
use yii\bootstrap\Html;
use yii\web\View;

/**
 * @var View $this
 * @var User $user
 */

AppLinkAsset::register($this);

$css = [
  '#person-box ul, #person-box li' => [
    'display' => 'block',
    'list-style-type' => 'none',
    'margin' => 0,
    'padding' => 0,
  ],
  '#profile .tab-content' => [
    'margin-top' => '15px',
  ],
];

/** @var string[] */
$links = [];
if (!TypeHelper::isBlank($user->twitter)) {
  $links[] = implode('', [
    Icon::twitter(),
    Html::a(
      Html::encode('@' . $user->twitter),
      sprintf('https://twitter.com/%s', rawurlencode($user->twitter)),
      [
        'rel' => 'nofollow noopener',
        'target' => '_blank',
      ],
    ),
  ]);
}

if (!TypeHelper::isBlank($user->sw_friend_code)) {
  $links[] = implode('', [
    Html::encode(implode('-', [
      'SW',
      substr($user->sw_friend_code, 0, 4),
      substr($user->sw_friend_code, 4, 4),
      substr($user->sw_friend_code, 8, 4),
    ])),
  ]);
}

if ($links !== []) {
  $this->registerCss(implode('', array_map(
    static fn ($key, $value): string => sprintf(
      '%s{%s}',
      $key,
      Html::cssStyleFromArray(array_map(strval(...), $value)),
    ),
    array_keys($css),
    array_values($css),
  )));

  echo Html::tag('ul', implode('', array_map(
    static fn (string $html): string => Html::tag('li', $html),
    $links,
  )));
}
