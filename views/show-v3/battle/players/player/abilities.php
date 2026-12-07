<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\RandomId;
use app\components\helpers\SendouInk;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\models\Ability3;
use app\models\Ability3Power;
use app\models\BattlePlayer3;
use app\models\BattleTricolorPlayer3;
use app\models\GearConfiguration3;
use app\models\GearConfigurationSecondary3;
use yii\bootstrap\BootstrapAsset;
use yii\bootstrap\BootstrapPluginAsset;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var BattlePlayer3|BattleTricolorPlayer3 $player
 * @var View $this
 * @var array<string, Ability3> $abilities
 */

$gears = [
  $player->headgear,
  $player->clothing,
  $player->shoes,
];

if (count(array_filter($gears, static fn ($gear): bool => (bool)$gear)) < 3) {
  return;
}

$className = 'abilities-' . substr(hash('sha256', __FILE__), 0, 8);
$this->registerCss(implode('', [
  ".{$className} .gear-block{background:#333;border-radius:5px;line-height:1;padding:0 2px}",
  ".{$className} .main-ability{font-size:2em;vertical-align:baseline;width:auto}",
  ".{$className} .sub-ability{font-size:1.25em;vertical-align:baseline;width:auto}",
]));

$powers = Ability3Power::summarize(
  $abilities,
  array_map(
    static fn (?GearConfiguration3 $gear): array => [
      $gear?->ability?->key,
      array_map(
        static fn (GearConfigurationSecondary3 $sub): ?string => $sub->ability?->key,
        array_slice(
          ArrayHelper::sort(
            $gear->gearConfigurationSecondary3s ?? [],
            static fn (GearConfigurationSecondary3 $a, GearConfigurationSecondary3 $b): int => $a->id <=> $b->id,
          ),
          0,
          3,
        ),
      ),
    ],
    $gears,
  ),
);

if ($powers !== []) {
  BootstrapAsset::register($this);
  BootstrapPluginAsset::register($this);

  $css = [
    '.ability-table' => [
      'table-layout' => 'fixed',
    ],
    '.ability-col-icon' => [
      'font-size' => '1.5em',
      'width' => 'calc(1em + 8px * 2)',
    ],
    '.ability-col-main, .ability-col-sub, .ability-col-ap' => [
      'width' => '5em',
    ],
    '.ability-table tbody .ability-col-icon' => [
      'background' => '#333',
    ],
  ];

  $this->registerCss(
    implode('', array_map(
      static fn (string $selector, array $style): string => vsprintf('%s{%s}', [
        $selector,
        Html::cssStyleFromArray($style),
      ]),
      array_keys($css),
      array_values($css),
    )),
  );
}

$modalId = vsprintf('%s-%s', [
  $className,
  RandomId::hex(),
]);

$sendouInkUrl = SendouInk::getBuildUrl3($player->weapon, ...$gears);

?>
<?= Html::beginTag('div', ['class' => ['mt-1', $className]]) . "\n" ?>
  <?= Html::beginTag($powers !== [] ? 'span' : null, [
    'data' => [
      'toggle' => 'modal',
      'target' => sprintf('#%s', $modalId),
    ],
    'style' => ['cursor' => 'pointer'],
  ]) . "\n" ?>
<?php foreach ($gears as $gear) { ?>
    <span class="d-inline-block gear-block"><?= implode('', [
      Html::tag(
        'span',
        Icon::s3Ability(ArrayHelper::getValue($gear ?? [], 'ability.key', 'unknown')) ?? '',
        ['class' => 'main-ability'],
      ),
      Html::tag(
        'span',
        implode('', array_map(
          static fn (?GearConfigurationSecondary3 $secondary): string => (string)Icon::s3Ability(
            ArrayHelper::getValue($secondary ?? [], 'ability.key', 'unknown'),
          ),
          array_slice(
            array_merge(
              ArrayHelper::sort(
                $gear->gearConfigurationSecondary3s ?? [],
                static fn (GearConfigurationSecondary3 $a, GearConfigurationSecondary3 $b): int => $a->id <=> $b->id,
              ),
              [null, null, null],
            ),
            0,
            3,
          ),
        )),
        ['class' => 'sub-ability'],
      ),
    ]) ?></span>
<?php } ?>
  <?= Html::endTag($powers !== [] ? 'span' : null) . "\n" ?>
<?php if ($powers !== []) { ?>
  <?= Html::beginTag('div', [
    'class' => 'fade modal',
    'id' => $modalId,
    'tabindex' => '-1',
  ]) . "\n" ?>
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <?= Html::button(
            Icon::close(),
            ['class' => 'close', 'data-dismiss' => 'modal'],
          ) . "\n" ?>
          <?= Html::tag(
            'h4',
            Html::encode(Yii::t('app', 'Ability')),
            ['class' => 'modal-title'],
          ) . "\n" ?>
        </div>
        <div class="modal-body p-0 mt-2 mb-0">
          <table class="table table-striped ability-table mb-0">
            <thead>
              <tr>
                <th class="omit text-center ability-col-icon"></th>
                <th class="omit text-center ability-col-name"></th>
                <?= Html::tag(
                  'th',
                  Html::encode(Yii::t('app', 'Effects')),
                  [
                    'class' => ['ability-col-ap', 'auto-tooltip', 'omit', 'text-center'],
                    'title' => Yii::t('app', 'Effects'),
                  ],
                ) . "\n" ?>
                <?= Html::tag(
                  'th',
                  Html::encode(Yii::t('app-show-v3', 'Mains')),
                  [
                    'class' => ['ability-col-main', 'auto-tooltip', 'omit', 'text-center'],
                    'title' => Yii::t('app', 'Primary Ability'),
                  ],
                ) . "\n" ?>
                <?= Html::tag(
                  'th',
                  Html::encode(Yii::t('app-show-v3', 'Subs')),
                  [
                    'class' => ['ability-col-sub', 'auto-tooltip', 'omit', 'text-center'],
                    'title' => Yii::t('app-battle', 'Secondary Abilities'),
                  ],
                ) . "\n" ?>
              </tr>
            </thead>
            <tbody>
<?php foreach ($powers as $power) { ?>
              <tr>
                <?= Html::tag(
                  'td',
                  Icon::s3Ability($power->ability->key) ?? '',
                  ['class' => 'ability-col-icon'],
                ) . "\n" ?>
                <td class="omit"><?= Html::encode(Yii::t('app-ability3', $power->ability->name)) ?></td>
<?php if ($power->ability->primary_only) { ?>
                <td class="text-center text-success"><?= Icon::check() ?></td>
                <td class="text-center">1</td>
                <td class="text-center"></td>
<?php } else {?>
                <?= Html::tag(
                  'td',
                  Html::encode(Yii::$app->formatter->asDecimal($power->ap() / 10, 1)),
                  ['class' => 'fw-bold text-center'],
                ) . "\n" ?>
                <?= Html::tag(
                  'td',
                  $power->main > 0
                    ? Html::encode(Yii::$app->formatter->asInteger($power->main))
                    : '',
                  ['class' => 'text-center'],
                ) . "\n" ?>
                <?= Html::tag(
                  'td',
                  $power->sub > 0
                    ? Html::encode(Yii::$app->formatter->asInteger($power->sub))
                    : '',
                  ['class' => 'text-center'],
                ) . "\n" ?>
<?php } ?>
              </tr>
<?php } ?>
            </tbody>
          </table>
        </div>
        <div class="modal-footer">
          <?= (!TypeHelper::isBlank($sendouInkUrl)
            ? Html::a(
              implode(' ', [
                Icon::popup(),
                Html::encode(Yii::t('app-show-v3', 'Check with Setup Analyzer')),
              ]),
              $sendouInkUrl,
              [
                'class' => 'btn btn-default',
                'rel' => 'nofollow noreferrer',
                'target' => '_blank',
              ],
            )
            : ''
          ) . "\n" ?>
          <?= Html::button(
            implode(' ', [
              Icon::close(),
              Html::encode(Yii::t('app', 'Close')),
            ]),
            [
              'class' => 'btn btn-default',
              'data-dismiss' => 'modal',
            ],
          ) . "\n" ?>
        </div>
      </div>
    </div>
  </div>
<?php } ?>
</div>
