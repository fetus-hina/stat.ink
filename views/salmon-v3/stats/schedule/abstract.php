<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\OverfishingStats;
use app\actions\salmon\v3\stats\schedule\Salmon3Summary;
use app\actions\salmon\v3\stats\schedule\Salmon3SummaryStats;
use app\components\widgets\Icon;
use app\enums\SalmonLobbyFilter3;
use app\models\Map3;
use app\models\SalmonEvent3;
use app\models\SalmonMap3;
use app\models\SalmonSchedule3;
use app\models\SalmonScheduleWeapon3;
use app\models\SalmonWaterLevel2;
use app\models\SplatoonVersion3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\DetailView;

/**
 *
 * @var Map3|SalmonMap3|null $map
 * @var OverfishingStats|null $overfishing
 * @var SalmonSchedule3|null $schedule
 * @var SplatoonVersion3|null $version
 * @var User $user
 * @var View $this
 * @var array<int, SalmonEvent3> $events
 * @var array<int, SalmonWaterLevel2> $tides
 * @var Salmon3Summary $stats
 */

$fmt = clone Yii::$app->formatter;
$fmt->nullDisplay = '-';

$totalAndAvg = static fn (Salmon3SummaryStats $values): string => sprintf(
  '%s (σ=%s) / %s: %s',
  Html::tag(
    'span',
    $fmt->asDecimal(
      $values->avg,
      2,
    ),
    [
      'class' => 'auto-tooltip',
      'title' => Yii::t('app-statistics', 'Average'),
    ],
  ),
  Html::tag(
    'span',
    $fmt->asDecimal(
      $values->sd,
      2,
    ),
    [
      'class' => 'auto-tooltip',
      'title' => Yii::t('app-statistics', 'Standard Deviation'),
    ],
  ),
  Yii::t('app', 'Total'),
  $fmt->asInteger($values->total),
);

echo DetailView::widget([
  'model' => $stats,
  'options' => [
    'class' => [
      'detail-view',
      'table',
      'table-bordered',
      'table-condensed',
      'table-striped',
      'w-auto',
    ],
  ],
  'attributes' => array_filter(
    [
      $schedule !== null
        ? [
          'label' => Yii::t('app', 'Lobby'),
          'format' => 'raw',
          'value' => match (true) {
            $schedule->big_map_id !== null => implode(' ', [
              Icon::s3BigRun(),
              Html::encode(Yii::t('app-salmon3', 'Big Run')),
            ]),
            $schedule->is_eggstra_work => implode(' ', [
              Icon::s3Eggstra(),
              Html::encode(Yii::t('app-salmon3', 'Eggstra Work')),
            ]),
            $schedule->map_id !== null => implode(' ', [
              Icon::s3Salmon(),
              Html::encode(Yii::t('app-salmon3', 'Normal Job')),
            ]),
            default => null,
          },
        ]
        : null,
      $schedule !== null && $schedule->salmonScheduleWeapon3s !== []
        ? [
          'label' => Yii::t('app-salmon3', 'Supplied Weapons'),
          'format' => 'raw',
          'value' => implode(' ', array_map(
            static fn (SalmonScheduleWeapon3 $model): ?string => match (true) {
              $model->weapon !== null => Icon::s3Weapon($model->weapon)
                ?? Html::tag('span', Icon::unknown(), [
                  'class' => 'auto-tooltip',
                  'title' => Yii::t('app-weapon3', $model->weapon->name ?? '?'),
                ]),
              $model->random !== null => Icon::s3SalmonRandom($model->random),
              default => Icon::unknown(),
            },
            $schedule->salmonScheduleWeapon3s,
          )),
        ]
        : null,
      [
        'label' => Yii::t('app-salmon2', 'Jobs'),
        'format' => 'raw',
        'value' => implode(' ', [
          $fmt->asInteger($stats->count),
          Html::a(
            Icon::search(),
            ['salmon-v3/index',
              'screen_name' => $user->screen_name,
              'f' => [
                'lobby' => (match (true) {
                  $schedule?->big_map_id !== null => SalmonLobbyFilter3::BigRun,
                  $schedule?->is_eggstra_work => SalmonLobbyFilter3::EggstraWork,
                  default => SalmonLobbyFilter3::Normal,
                })->value,
                'term' => $schedule !== null ? 'term' : null,
                'term_from' => $schedule !== null ? sprintf('@%d', new DateTimeImmutable($schedule->start_at)->getTimestamp()) : null,
                'term_to' => $schedule !== null ? sprintf('@%d', new DateTimeImmutable($schedule->end_at)->getTimestamp()) : null,
              ],
            ],
          ),
        ]),
      ],
      [
        'label' => Yii::t('app-salmon2', 'Clear %'),
        'format' => 'raw',
        'value' => vsprintf('%s (%s: %s)', [
          Html::tag(
            'span',
            Html::encode(
              $fmt->asPercent($stats->clearRate(), 1),
            ),
            [
              'class' => 'auto-tooltip',
              'title' => Yii::t('app', '{nFormatted} {n, plural, =1{time} other{times}}', [
                'n' => $stats->cleared,
                'nFormatted' => $fmt->asInteger($stats->cleared),
              ]),
            ],
          ),
          Html::encode(Yii::t('app-salmon2', 'Avg. Waves')),
          Html::encode(
            match (is_float($v = $stats->avgWaves)) {
              true => $fmt->asDecimal($v, 2),
              default => '-',
            },
          ),
        ]),
      ],
      [
        'label' => Yii::t('app-salmon3', 'King Salmonid Defeat Rate'),
        'format' => 'raw',
        'value' => trim(
          implode(' ', [
            version_compare($version->tag ?? '0.0.0', '6.0.0', '>=') && $schedule?->king !== null
              ? Icon::s3BossSalmonid($schedule->king)
              : '',
            Html::encode(
              match ($v = $stats->kingDefeatRate()) {
                null => Yii::t('app', 'N/A'),
                default => vsprintf('%s (%s / %s)', [
                  $fmt->asPercent($v, 1),
                  $fmt->asInteger($stats->kingDefeated),
                  $fmt->asInteger($stats->kingAppears),
                ]),
              },
            ),
          ]),
        ),
      ],
      [
        'label' => Yii::t('app-salmon3', 'Max. Hazard Level (cleared)'),
        'format' => 'raw',
        'value' => match ($v = $stats->maxDangerRate) {
          null => '-',
          default => $v >= 333
            ? vsprintf('%s %s', [
              Icon::s3HazardLevelMax(),
              $fmt->asPercent(3.33, 0),
            ])
            : $fmt->asPercent(((int)$v) / 100, 0),
        },
      ],
      [
        'label' => vsprintf('%s (%s)', [
          Yii::t('app-statistics', 'Maximum'),
          Yii::t('app-salmon3', 'Team Total'),
        ]),
        'format' => 'raw',
        'value' => implode('', [
          Html::tag(
            'span',
            implode(' ', [
              Icon::goldenEgg(),
              $fmt->asInteger($stats->golden->max),
            ]),
            ['class' => 'nobr mr-3'],
          ),
          Html::tag(
            'span',
            implode(' ', [
              Icon::powerEgg(),
              $fmt->asInteger($stats->power->max),
            ]),
            ['class' => 'nobr mr-3'],
          ),
        ]),
      ],
      [
        'label' => vsprintf('%s (%s)', [
          Yii::t('app-statistics', 'Average'),
          Yii::t('app-salmon3', 'Team Total'),
        ]),
        'format' => 'raw',
        'value' => implode('', [
          Html::tag(
            'span',
            implode(' ', [
              Icon::goldenEgg(),
              $fmt->asDecimal($stats->golden->avg, 1),
              Html::tag(
                'small',
                sprintf('(σ=%s)', $fmt->asDecimal($stats->golden->sd, 1)),
                ['class' => 'auto-tooltip text-muted', 'title' => Yii::t('app-statistics', 'Standard Deviation')],
              ),
            ]),
            ['class' => 'nobr mr-3'],
          ),
          Html::tag(
            'span',
            implode(' ', [
              Icon::powerEgg(),
              $fmt->asDecimal($stats->power->avg, 0),
              Html::tag(
                'small',
                sprintf('(σ=%s)', $fmt->asDecimal($stats->power->sd, 0)),
                ['class' => 'auto-tooltip text-muted', 'title' => Yii::t('app-statistics', 'Standard Deviation')],
              ),
            ]),
            ['class' => 'nobr mr-3'],
          ),
        ]),
      ],
      [
        'label' => vsprintf('%s (%s)', [
          Yii::t('app-statistics', 'Maximum'),
          Yii::t('app-salmon3', 'Personal'),
        ]),
        'format' => 'raw',
        'value' => implode('', [
          Html::tag(
            'span',
            implode(' ', [
              Icon::goldenEgg(),
              $fmt->asInteger($stats->goldenIndividual->max),
            ]),
            ['class' => 'nobr mr-3'],
          ),
          Html::tag(
            'span',
            implode(' ', [
              Icon::powerEgg(),
              $fmt->asInteger($stats->powerIndividual->max),
            ]),
            ['class' => 'nobr mr-3'],
          ),
        ]),
      ],
      [
        'label' => vsprintf('%s (%s)', [
          Yii::t('app-statistics', 'Average'),
          Yii::t('app-salmon3', 'Personal'),
        ]),
        'format' => 'raw',
        'value' => implode('', [
          Html::tag(
            'span',
            implode(' ', [
              Icon::goldenEgg(),
              $fmt->asDecimal($stats->goldenIndividual->avg, 1),
              Html::tag(
                'small',
                sprintf('(σ=%s)', $fmt->asDecimal($stats->goldenIndividual->sd, 1)),
                ['class' => 'auto-tooltip text-muted', 'title' => Yii::t('app-statistics', 'Standard Deviation')],
              ),
            ]),
            ['class' => 'nobr mr-3'],
          ),
          Html::tag(
            'span',
            implode(' ', [
              Icon::powerEgg(),
              $fmt->asDecimal($stats->powerIndividual->avg, 0),
              Html::tag(
                'small',
                sprintf('(σ=%s)', $fmt->asDecimal($stats->powerIndividual->sd, 0)),
                ['class' => 'auto-tooltip text-muted', 'title' => Yii::t('app-statistics', 'Standard Deviation')],
              ),
            ]),
            ['class' => 'nobr mr-3'],
          ),
        ]),
      ],
      $overfishing !== null
        ? [
          'label' => Yii::t('app-salmon-overfishing', 'Overfishing'),
          'format' => 'raw',
          'value' => implode('', [
            Html::button(
              implode(' ', [
                Icon::goldenEgg(),
                Html::encode(Yii::t('app-salmon-overfishing', 'Overfishing Stats')),
              ]),
              [
                'class' => 'btn btn-default btn-xs',
                'data' => [
                  'toggle' => 'modal',
                  'target' => '#overfishing-stats',
                ],
              ],
            ),
            $this->render('overfishing', [
              'events' => $events,
              'modalId' => 'overfishing-stats',
              'stats' => $overfishing,
              'tides' => $tides,
            ]),
          ]),
        ]
        : null,
      [
        'label' => Yii::t('app-salmon3', 'Scales'),
        'format' => 'raw',
        'value' => implode('', [
          Html::tag(
            'span',
            implode(' ', [
              Icon::goldScale(),
              $fmt->asInteger($stats->totalGoldScale),
            ]),
            ['class' => 'nobr mr-3'],
          ),
          Html::tag(
            'span',
            implode(' ', [
              Icon::silverScale(),
              $fmt->asInteger($stats->totalSilverScale),
            ]),
            ['class' => 'nobr mr-3'],
          ),
          Html::tag(
            'span',
            implode(' ', [
              Icon::bronzeScale(),
              $fmt->asInteger($stats->totalBronzeScale),
            ]),
            ['class' => 'nobr mr-3'],
          ),
        ]),
      ],
      [
        'label' => Icon::s3Rescues() . ' ' . Yii::t('app-salmon3', 'Rescues'),
        'format' => 'raw',
        'value' => $totalAndAvg($stats->rescues),
      ],
      [
        'label' => Icon::s3Rescued() . ' ' . Yii::t('app-salmon3', 'Rescued'),
        'format' => 'raw',
        'value' => $totalAndAvg($stats->rescued),
      ],
      [
        'label' => Yii::t('app-salmon2', 'Boss Salmonids'),
        'format' => 'raw',
        'value' => $totalAndAvg($stats->defeatBoss),
      ],
    ],
    static fn (?array $row): bool => $row !== null && $row['value'] !== null,
  ),
]);
