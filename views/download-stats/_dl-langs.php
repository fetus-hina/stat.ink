<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\DownloadsPageAsset;
use app\components\widgets\FlagIcon;
use app\components\widgets\Icon;
use app\models\Language;
use yii\db\ActiveQuery;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var string $route
 */

DownloadsPageAsset::register($this);

$langs = Language::find()
  ->standard()
  ->with([
    'languageCharsets' => static function (ActiveQuery $query): void {
      $query->innerJoinWith('charset')
        ->orderBy(['{{charset}}.[[order]]' => SORT_ASC]);
    },
  ])
  ->orderBy(['name' => SORT_ASC])
  ->all();
?>
<ul class="dl-langs">
<?php foreach ($langs as $lang) { ?>
<?php if ($lang->languageCharsets !== []) { ?>
  <li>
    <?= Html::tag(
      'span',
      implode(' ', [
        (string)(substr($lang->lang, 3, 2) |> strtolower(...) |> FlagIcon::fg(...)),
        Html::encode($lang->name),
      ]),
      ['class' => 'lang'],
    ) . "\n" ?>
    <span class="charsets">
<?php foreach ($lang->languageCharsets as $_charset) { ?>
<?php $charset = $_charset->charset ?>
      <span class="charset">
        <?= Html::a(
          trim(
            implode(' ', [
              $_charset->is_win_acp ? Icon::windows() : '',
              Html::encode($charset->name),
            ]),
          ),
          [$route,
            'lang' => $lang->lang,
            'charset' => $charset->php_name,
          ],
          [
            'hreflang' => $lang->lang,
            'rel' => 'nofollow',
          ],
        ) . "\n" ?>
      </span>
<?php if ($charset->name === 'UTF-8') { ?>
        <span class="charset">
          <?= Html::a(
            Html::encode($charset->name) . '(BOM)',
            [$route,
              'lang' => $lang->lang,
              'charset' => $charset->php_name,
              'bom' => 1,
            ],
            [
              'hreflang' => $lang->lang,
              'rel' => 'nofollow',
            ],
          ) . "\n" ?>
        </span>
<?php } elseif ($charset->name === 'UTF-16LE') { ?>
        <span class="charset">
          <?= Html::a(
            Html::encode($charset->name) . '(TSV)',
            [$route,
              'lang' => $lang->lang,
              'charset' => $charset->php_name,
              'tsv' => 1,
            ],
            [
              'hreflang' => $lang->lang,
              'rel' => 'nofollow',
            ],
          ) . "\n" ?>
        </span>
<?php } ?>
<?php } ?>
    </span>
  </li>
<?php } ?>
<?php } ?>
</ul>
