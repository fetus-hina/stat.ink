<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\IrasutoyaAsset;
use app\components\helpers\Blackout;
use app\components\helpers\TypeHelper;
use app\components\widgets\FA;
use app\models\Battle2;
use app\models\BattlePlayer2;
use statink\yii2\anonymizer\AnonymizerAsset;
use yii\bootstrap\Html;
use yii\web\View;

/**
 * @var Battle2 $battle
 * @var BattlePlayer2 $player
 * @var View $this
 * @var int $historyCount
 * @var string $teamKey
 */

$namePartInner = trim(implode(' ', [
  // identicon
  (static function () use ($player): string {
    if (($url = $player->iconUrl) === '') {
      return '';
    }
    return Html::img(
      $url,
      [
        'class' => 'auto-tooltip',
        'title' => trim((string)$player->splatnet_id) !== ''
          ? sprintf('ID: %s', $player->splatnet_id)
          : '',
        'style' => [
          'width' => '1.2em',
          'height' => 'auto',
        ],
      ],
    );
  })(),
  // top player
  (static function () use ($player): string {
    if ($player->top_500 !== true) {
      return '';
    }

    return Html::tag('span', '', [
      'class' => 'fas fa-chess-queen',
    ]);
  })(),
  // name
  (function () use ($battle, $player, $teamKey): string {
    $lobbyKey = $battle->lobby->key ?? '';
    $anonymize = Blackout::isNameHidden(
      mode: $battle->user->blackoutListMode,
      name: $player->name,
      isMe: (bool)$player->is_me,
      isForceBlackouted: static fn (): bool => $player->isForceBlackouted,
      isViewedByOwner: Yii::$app->user->getIdentity()?->id === $battle->user_id,
      isPrivate: $lobbyKey === 'private' || ($battle->mode->key ?? '') === 'private',
      // Same team of a squad battle (4 players)
      isFriend: $battle->isGachi && $lobbyKey === 'squad_4' && $teamKey === 'my',
    );
    if (!$anonymize && trim((string)$player->name) !== '') {
      return ((string)$player->name) |> trim(...) |> Html::encode(...);
    } else {
      AnonymizerAsset::register($this);
      return Html::tag(
        'span',
        Html::encode(str_repeat('*', 10)),
        [
          'title' => Yii::t('app', 'Anonymized'),
          'class' => 'auto-tooltip anonymize',
          'data' => [
            'anonymize' => (static fn (string $raw): string => substr(
              hash(
                'sha256',
                preg_match('/^([0-9a-f]{2}+)[0-9a-f]?$/', $raw, $match) === 1
                  ? TypeHelper::string(hex2bin($match[1]))
                  : $raw,
              ),
              0,
              40,
            ))($player->anonymizeSeed),
          ],
        ],
      );
    }
  })(),
]));

$user = $player->getUser();
$namePart = $user !== null
  ? Html::a($namePartInner, ['show-user/profile', 'screen_name' => $user->screen_name])
  : Html::tag('span', $namePartInner);

$speciesIconInner = '';
if ($player->species !== null) {
  $asset = IrasutoyaAsset::register($this);
  $img = $asset->img($player->species->key . '.png', [
    'alt' => Yii::t('app', $player->species->name),
    'title' => Yii::t('app', $player->species->name),
    'class' => 'auto-tooltip',
    'style' => [
      'height' => 'calc(1.2em - 2px)',
    ],
  ]);
  $speciesIconInner = Html::tag('span', $img, [
    'style' => [
      'display' => 'inline-block',
      'line-height' => '1',
      'padding' => '1px',
      'background' => $player->species->key === 'inkling' ? '#333' : '#ddd',
      'border-radius' => '4px',
    ],
  ]);
}

$playerBattleLink = [];
if (
  $historyCount > 1 &&
  !$player->is_me &&
  $player->splatnet_id !== null &&
  preg_match('/^[0-9a-f]{16}$/', (string)$player->splatnet_id) === 1
) {
  $playerBattleLink[] = Html::a(
    (string)FA::fas('history'),
    ['show-v2/user',
      'screen_name' => $battle->user->screen_name,
      'filter' => [
        'filter' => sprintf('with:%s', (string)$player->splatnet_id),
      ],
    ],
    [
      'class' => 'mr-1 auto-tooltip',
      'title' => Yii::t('app-show-v2', '{nFormatted} {n, plural, =1{battle} other{battles}}', [
        'n' => $historyCount,
        'nFormatted' => Yii::$app->formatter->asInteger($historyCount),
      ]),
    ],
  );
}

echo Html::tag(
  'div',
  implode('', [
    Html::tag('span', $namePart),
    Html::tag('span', implode('', [
      implode('', $playerBattleLink),
      $speciesIconInner,
    ])),
  ]),
  [
    'style' => [
      'display' => 'flex',
      'align-items' => 'center',
      'justify-content' => 'space-between',
    ],
  ],
);
