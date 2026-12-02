<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\AppLinkAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\FlagIcon;
use app\components\widgets\Icon;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 */

$icon = AppLinkAsset::register($this);
$jp = function (): string {
  return (string)FlagIcon::fg('jp');
};
$eu = function (): string {
  return (string)FlagIcon::fg('eu');
};
$us = function (): string {
  return (String)FlagIcon::fg('us');
};

$list = [
  [
    // S3 official {{{
    'name' => implode(' ', [
      Icon::splatoon3(),
      Html::encode(Yii::t('app-layouts', '{title} Official Website', [
        'title' => Yii::t('app', 'Splatoon 3'),
      ])),
    ]),
    'sub' => [
      [
        'url' => 'https://www.nintendo.co.jp/switch/av5ja/',
        'name' => implode(' ', [
          $jp(),
          Html::encode(Yii::t('app-layouts', 'Japan')),
        ]),
      ],
      [
        'url' => 'https://splatoon.nintendo.com/',
        'name' => implode(' ', [
          $us(),
          Html::encode(Yii::t('app-layouts', 'North America')),
        ]),
      ],
      [
        'url' => 'https://www.nintendo.co.uk/Games/Nintendo-Switch-games/Splatoon-3-1924751.html',
        'name' => implode(' ', [
          $eu(),
          Html::encode(Yii::t('app-layouts', 'Europe')),
        ]),
      ],
    ],
    // }}}
  ],
  [
    // S2 official {{{
    'name' => implode(' ',[
      Icon::splatoon2(),
      Html::encode(Yii::t('app-layouts', '{title} Official Website', [
        'title' => Yii::t('app', 'Splatoon 2'),
      ])),
    ]),
    'sub' => [
      [
        'url' => 'https://www.nintendo.co.jp/switch/aab6a/',
        'name' => implode(' ', [
          $jp(),
          Html::encode(Yii::t('app-layouts', 'Japan')),
        ]),
      ],
      [
        'url' => 'https://splatoon.nintendo.com/',
        'name' => implode(' ', [
          $us(),
          Html::tag('del', Html::encode(Yii::t('app-layouts', 'North America'))),
        ]),
      ],
      [
        'url' => 'https://www.nintendo.co.uk/Games/Nintendo-Switch-games/Splatoon-2-1173295.html',
        'name' => implode(' ', [
          $eu(),
          Html::encode(Yii::t('app-layouts', 'Europe')),
        ]),
      ],
    ],
    // }}}
  ],
  [
    // S1 official {{{
    'name' => implode(' ',[
      Icon::splatoon1(),
      Html::encode(Yii::t('app-layouts', '{title} Official Website', [
        'title' => Yii::t('app', 'Splatoon'),
      ])),
    ]),
    'sub' => [
      [
        'url' => 'https://www.nintendo.co.jp/wiiu/agmj/',
        'name' => implode(' ', [
          $jp(),
          Html::encode(Yii::t('app-layouts', 'Japan')),
        ]),
      ],
      [
        'url' => 'http://splatoon.nintendo.com/splatoon/',
        'name' => implode(' ', [
          $us(),
          Html::tag('del', Html::encode(Yii::t('app-layouts', 'North America'))),
        ]),
      ],
      [
        'url' => 'https://www.nintendo.co.uk/Games/Wii-U-games/Splatoon-892510.html',
        'name' => implode(' ', [
          $eu(),
          Html::encode(Yii::t('app-layouts', 'Europe')),
        ]),
      ],
    ],
    // }}}
  ],
  [
    // Twitter {{{
    'name' => implode(' ', [
      Icon::twitter(),
      Html::encode(Yii::t('app-layouts', 'Official Twitter')),
    ]),
    'sub' => [
      [
        'url' => 'https://twitter.com/SplatoonJP',
        'name' => implode(' ', [
          $jp(),
          Html::encode(Yii::t('app-layouts', 'Japan')),
        ]),
      ],
      [
        'url' => 'https://twitter.com/SplatoonNA',
        'name' => implode(' ', [
          $us(),
          Html::encode(Yii::t('app-layouts', 'North America')),
        ]),
      ],
      [
        'url' => 'https://twitter.com/NintendoAmerica',
        'name' => implode(' ', [
          $us(),
          Html::encode(Yii::t('app-layouts', 'North America')),
          Html::encode('(Nintendo)'),
        ]),
      ],
      [
        'url' => 'https://twitter.com/NintendoVS',
        'name' => implode(' ', [
          $us(),
          Html::encode(Yii::t('app-layouts', 'North America')),
          Html::encode('(Nintendo VS)'),
        ]),
      ],
      [
        'url' => 'https://twitter.com/NintendoEurope',
        'name' => implode(' ', [
          $eu(),
          Html::encode(Yii::t('app-layouts', 'Europe')),
          Html::encode('(Nintendo)'),
        ]),
      ],
    ],
    // }}}
  ],
  [
    // Splatoon Base website {{{
    'name' => Html::encode(Yii::t('app-layouts', 'Splatoon Base Official Website')),
    'sub' => [
      [
        'url' => 'https://www.nintendo.co.jp/character/splatoon/',
        'name' => implode(' ', [
          $jp(),
          Html::encode(Yii::t('app-layouts', 'Japanese')),
        ]),
      ],
      [
        'url' => 'https://www.nintendo.co.jp/character/splatoon/en/',
        'name' => implode(' ', [
          $us(),
          Html::encode(Yii::t('app-layouts', 'English')),
        ]),
      ],
    ],
    // }}}
  ],
  [
    // Official app {{{
    'name' => Html::encode(Yii::t('app-layouts', 'Nintendo Switch Online app')),
    'sub' => [
      [
        'url' => 'https://play.google.com/store/apps/details?id=com.nintendo.znca',
        'name' => implode('', [
          Icon::android(),
          Html::encode(Yii::t('app-layouts', 'Android')),
        ]),
      ],
      [
        'url' => 'https://apps.apple.com/app/nintendo-switch-online/id1234806557',
        'name' => implode('', [
          Icon::ios(),
          Html::encode(Yii::t('app-layouts', 'iOS (iPhone/iPad)')),
        ]),
      ],
    ],
    // }}}
  ],
  [],
  [
    // s3s
    'url' => 'https://github.com/frozenpandaman/s3s',
    'name' => implode(' ', [
      Html::encode(Yii::t('app', 's3s')),
      Icon::windows(),
      Icon::macOs(),
      Icon::linux(),
    ]),
  ],
  [
    // s3si.ts
    'url' => 'https://github.com/spacemeowx2/s3si.ts',
    'name' => implode(' ', [
      Html::encode(Yii::t('app', 's3si.ts')),
      Icon::windows(),
      Icon::macOs(),
      Icon::linux(),
    ]),
  ],
  [],
  [
    'name' => implode(' ', [
      Icon::splatoon2(),
      Html::encode(Yii::t('app-layouts', 'Apps for {version}', ['version' => Yii::t('app', 'Splatoon 2')])),
    ]),
    'sub' => [
      [
        'url' => 'https://github.com/frozenpandaman/splatnet2statink',
        'name' => implode(' ', [
          Html::encode(Yii::t('app', 'splatnet2statink')),
          Icon::windows(),
          Icon::macOs(),
          Icon::linux(),
        ]),
      ],
      [
        'url' => 'https://github.com/hymm/squid-tracks',
        'name' => implode(' ', [
          $icon->squidTracks,
          Html::tag('del', Html::encode(Yii::t('app', 'SquidTracks'))),
          Icon::windows(),
          Icon::macOs(),
          Icon::linux(),
        ]),
      ],
      [
        'name' => implode(' ', [
          $icon->ikarecJa,
          Html::tag('del', Html::encode(Yii::t('app-layouts', 'IkaRec 2'))),
          Icon::android(),
        ]),
        'url' => 'https://play.google.com/store/apps/details?id=com.syanari.merluza.ikarec2',
      ],
    ],
  ],
  [
    'name' => implode(' ', [
      Icon::splatoon1(),
      Html::encode(Yii::t('app-layouts', 'Apps for {version}', ['version' => Yii::t('app', 'Splatoon 1')])),
    ]),
    'sub' => [
      [
        'name' => implode(' ', [
          $icon->ikalog,
          Html::encode(Yii::t('app', 'IkaLog')),
          Icon::windows(),
          Icon::macOs(),
          Icon::linux(),
        ]),
        'sub' => [
          [
            'url' => 'https://github.com/hasegaw/IkaLog/wiki/ja_WinIkaLog',
            'name' => implode(' ', [
              $jp(),
              Html::encode('日本語'),
            ]),
          ],
          [
            'url' => 'https://github.com/hasegaw/IkaLog/wiki/en_Home',
            'name' => implode(' ', [
              $us(),
              Html::encode('English'),
            ]),
          ],
          [],
          [
            'url' => 'https://hasegaw.github.io/IkaLog/',
            'name' => implode(' ', [
              Icon::download(),
              Html::encode(Yii::t('app-layouts', 'IkaLog Download Page')),
              '(' . Icon::windows() . ' ' . Html::encode(Yii::t('app-layouts', 'Windows')) . ')',
            ]),
          ],
        ],
      ],
      [
        'url' => 'https://play.google.com/store/apps/details?id=com.syanari.merluza.ikarec',
        'name' => implode(' ', [
          $icon->ikarecJa,
          $jp(),
          Html::tag(
            'del',
            implode(' ', [
              Html::encode(Yii::t('app', 'IkaRec')),
              '(' . Html::encode(Yii::t('app-layouts', 'for {title}', [
                'title' => Yii::t('app', 'Splatoon'),
              ])) . ' / 日本語)',
            ]),
          ),
          Icon::android(),
        ]),
      ],
      [
        'url' => 'https://play.google.com/store/apps/details?id=ink.pocketgopher.ikarec',
        'name' => implode(' ', [
          $icon->ikarecEn,
          $us(),
          Html::encode(Yii::t('app', 'IkaRec')),
          '(' . Html::encode(Yii::t('app-layouts', 'for {title}', [
            'title' => Yii::t('app', 'Splatoon'),
          ])) . ' / English)',
          Icon::android(),
        ]),
      ],
    ],
  ],
  [],
  [
    'url' => 'https://ikanakama.ink/',
    'name' => implode(' ', [
      $icon->ikanakama,
      Html::encode(Yii::t('app-layouts', 'Ika-Nakama')),
    ]),
  ],
  [
    'url' => 'https://fest.ink/',
    'name' => implode(' ', [
      $icon->festink,
      Html::encode(Yii::t('app-layouts', 'fest.ink')),
    ]),
  ],
  [],
  [
    'url' => 'https://blog.fetus.jp/',
    'name' => implode(' ', [
      Icon::blog(),
      Html::encode(Yii::t('app-layouts', 'Blog')),
    ]),
  ],
  [
    'url' => 'https://github.com/fetus-hina/stat.ink',
    'name' => implode(' ', [
      Icon::github(),
      Html::encode(Yii::t('app-layouts', 'Source Code')),
    ]),
  ],
];

// An entry is an empty array for a divider, or has a name, a URL and optionally the sub entries
$renderEntry = static function (array $entry) use (&$renderEntry): string {
  if (!$entry) {
    return Html::tag('li', '', ['class' => 'divider']);
  }

  $sub = isset($entry['sub']) ? TypeHelper::array($entry['sub']) : [];
  // A URL or a route, as Html::a() accepts
  $url = $entry['url'] ?? '#';
  if (!is_string($url) && !is_array($url)) {
    throw new TypeError('The URL of a link is not a string or an array');
  }

  return Html::tag(
    'li',
    implode('', [
      Html::a(
        TypeHelper::string($entry['name']),
        $url,
        $sub ? ['data-toggle' => 'dropdown'] : []
      ),
      $sub
        ? Html::tag(
          'ul',
          implode('', array_map(
            static fn (mixed $subEntry): string => $renderEntry(TypeHelper::array($subEntry)),
            $sub,
          )),
          ['class' => 'dropdown-menu']
        )
        : ''
    ]),
    ['class' => $sub ? 'dropdown-submenu' : '']
  );
};
?>
<?= Html::a(
  implode('', [
    Icon::link(),
    Html::encode(Yii::t('app-layouts', 'Links')),
    ' ',
    Html::tag('span', '', ['class' => 'caret']),
  ]),
  '#',
  [
    'class' => 'dropdown-toggle',
    'data' => [
      'toggle' => 'dropdown',
    ],
    'role' => 'button',
    'aria-haspopup' => 'true',
    'aria-expanded' => 'false',
  ]
) . "\n" ?>
<?= Html::tag('ul', implode('', array_map($renderEntry, $list)), ['class' => 'dropdown-menu']) ?>
