<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\InlineListAsset;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 */

InlineListAsset::register($this);

$params = Yii::$app->params;

$ver = Yii::$app->version;
// config/git-revision.php is generated at deployment and may be absent, so the values are checked
// whether PHPStan knows the file or not
$revL = TypeHelper::stringOrNull(ArrayHelper::getValue($params, 'gitRevision.longHash'));
$revS = TypeHelper::stringOrNull(ArrayHelper::getValue($params, 'gitRevision.shortHash'));
$tmp = TypeHelper::stringOrNull(ArrayHelper::getValue($params, 'gitRevision.lastCommitted'));
if (!TypeHelper::isBlank($tmp)) {
  $committed = new DateTimeImmutable($tmp)->setTimezone(new DateTimeZone(Yii::$app->timeZone));
} else {
  $committed = null;
}

$discordInviteCode = ArrayHelper::getValue(Yii::$app->params, 'discordInviteCode');
if (!is_string($discordInviteCode)) {
  $discordInviteCode = null;
}

?>
<footer class="footer">
  <div class="container text-muted">
    <div class="footer-version">
      <?= Html::encode(Yii::$app->name) . "\n" ?>
      <?= implode(', ', array_filter([
        sprintf(
          'Version %s',
          Html::encode($ver),
        ),
        (!TypeHelper::isBlank($revL) && !TypeHelper::isBlank($revS))
          ? sprintf(
            'Revision %s',
            Html::a(
              Html::encode($revS),
              'https://github.com/fetus-hina/stat.ink/tree/' . $revL,
            ),
          )
          : null,
        $committed !== null
          ? Html::tag(
            'time',
            Html::encode(
              Yii::$app->formatter->asRelativeTime(
                $committed,
                DateTimeHelper::requestTime(),
              ),
            ),
            [
              'datetime' => $committed->setTimezone(new DateTimeZone('Etc/UTC'))->format(DateTime::ATOM),
            ],
          )
          : null,
      ], static fn (mixed $v): bool => !TypeHelper::isBlank($v))) . "\n" ?>
    </div>
    <div class="footer-author">
      <?= implode(' ', [
        Html::encode(sprintf(
          'Copyright © 2015-%s AIZAWA Hina.',
          $committed !== null ? $committed->format('Y') : 2017,
        )),
        Html::a(
          Icon::github(),
          'https://github.com/fetus-hina',
          [
            'title' => 'GitHub: fetus-hina',
            'class' => 'auto-tooltip',
          ],
        ),
        Html::a(
          Icon::twitter(),
          'https://twitter.com/fetus_hina',
          [
            'title' => 'Twitter: fetus_hina',
            'class' => 'auto-tooltip',
          ],
        ),
        Html::a(
          Icon::mastodon(),
          'https://don.fetus.jp/@fetus_hina',
          [
            'title' => 'Fediverse: @fetus_hina@don.fetus.jp',
            'class' => 'auto-tooltip',
          ],
        ),
        Html::a(
          Icon::bluesky(),
          'https://bsky.app/profile/fetus.jp',
          [
            'title' => 'Bluesky: @fetus.jp',
            'class' => 'auto-tooltip',
          ],
        ),
      ]) . "\n" ?>
    </div>
    <div class="footer-nav">
      <?= Html::tag(
        'ul',
        implode(
          '',
          array_map(
            static fn (?string $html): ?string => is_string($html) ? Html::tag('li', $html) : null,
            array_filter(
              [
                Html::a(
                  Html::encode(Yii::t('app-layouts', 'API (Splatoon 3)')),
                  'https://github.com/fetus-hina/stat.ink/wiki/Spl3-API:-Battle-%EF%BC%8D-Post',
                  ['target' => '_blank', 'rel' => 'noopener'],
                ),
                Html::a(
                  Html::encode(Yii::t('app-layouts', 'API (Splatoon 2)')),
                  'https://github.com/fetus-hina/stat.ink/tree/master/doc/api-2',
                  ['target' => '_blank', 'rel' => 'noopener'],
                ),
                Html::a(
                  Html::encode(Yii::t('app-layouts', 'API (Splatoon)')),
                  ['/site/api'],
                  ['target' => '_blank', 'rel' => 'noopener'],
                ),
                Html::a(
                  Html::encode(Yii::t('app-privacy', 'Privacy Policy')),
                  ['/site/privacy'],
                ),
                Html::a(
                  Html::encode(Yii::t('app-site', 'Open Source Licenses')),
                  ['/site/license'],
                ),
                !TypeHelper::isBlank($discordInviteCode)
                  ? Html::a(
                    Html::img(
                      'https://img.shields.io/badge/Discord-%235865F2.svg?style=for-the-badge&logo=discord&logoColor=white',
                      [
                        'alt' => 'Discord',
                        'class' => 'auto-tooltip',
                        'height' => (string)round(28 * 0.5),
                        'title' => Yii::t('app-site', '{siteName} Discord Community', ['siteName' => Yii::$app->name]),
                        'width' => (string)round(104 * 0.5),
                      ],
                    ),
                    sprintf('https://discord.gg/%s', rawurlencode($discordInviteCode)),
                    ['target' => '_blank', 'rel' => 'nofollow noopener'],
                  )
                  : null,
              ],
              static fn (?string $v): bool => $v !== null,
            ),
          ),
        ),
        ['class' => 'inline-list'],
      ) . "\n" ?>
    </div>
    <div class="footer-notice">
      <?= implode('<br>', [
        Html::encode(
          Yii::t('app-layouts', 'This website is an UNOFFICIAL SERVICE. It is not related to the Splatoon development team or Nintendo.'),
        ),
        implode(' ', [
          Html::encode(
            Yii::t('app-layouts', 'This website is an open source project. It is under the MIT License. The source code is available on GitHub.'),
          ),
          Html::a(
            Icon::github(),
            'https://github.com/fetus-hina/stat.ink',
          ),
        ]),
        implode(' ', [
          Html::encode(
            Yii::t('app-layouts', 'Feedback or suggestions are welcome. Please contact me via GitHub or Twitter.'),
          ),
          Html::a(
            Icon::github(),
            'https://github.com/fetus-hina/stat.ink',
          ),
          Html::a(
            Icon::twitter(),
            'https://twitter.com/fetus_hina',
          ),
        ]),
        implode(' ', [
          Yii::t('app-layouts', 'Thanks to {user} for their contribution.', [
            'user' => Html::a(Html::encode('@hacceuee'), 'https://github.com/hacceuee'),
          ]),
          Yii::t('app-layouts', '{package} is used for icons and other images.', [
            'package' => Html::a(
              Html::encode('s3-pixel-icons'),
              'https://github.com/hacceuee/s3-pixel-icons',
            ),
          ]),
        ]),
      ]) . "\n" ?>
    </div>
    <div class="footer-powered">
      <?= sprintf(
        '%s %s, %s<br>',
        Html::encode(Yii::t('app-layouts', 'Powered by')),
        Html::a(
          Html::encode('Yii Framework ' . Yii::getVersion()),
          'http://www.yiiframework.com/',
        ),
        Html::a(
          Html::encode('PHP ' . phpversion()),
          'http://php.net/',
        ),
      ) . "\n" ?>
      <?= sprintf(
        '%s %s.',
        Html::encode(Yii::t('app-layouts', 'Served by')),
        Html::encode(php_uname('n')),
      ) . "\n" ?>
    </div>
  </div>
</footer>
