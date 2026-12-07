<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\TypeHelper;
use app\components\i18n\Formatter;
use app\components\widgets\FA;
use app\components\widgets\Label;
use app\components\widgets\PrivateNote;
use app\components\widgets\SalmonHazardHistory;
use app\models\Salmon2;
use app\models\SalmonSchedule2;
use app\models\SalmonTitle2;
use app\models\User;
use yii\bootstrap\Progress;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\DetailView;

/**
 * @var Salmon2 $model
 * @var User $user
 * @var View $this
 */

$formatter = clone Yii::$app->formatter;
$formatter->nullDisplay = '';

$widget = Yii::createObject([
  'class' => DetailView::class,
  'model' => $model,
  'formatter' => $formatter,
  'options' => [
    'class' => 'table table-striped',
  ],
  'attributes' => [
    [
      'attribute' => 'splatnet_number',
      'format' => 'integer',
    ],
    [
      'attribute' => 'stage_id',
      'value' => Yii::t('app-salmon-map2', $model->stage->name ?? ''),
    ],
    [
      'label' => Yii::t('app-results', 'Result'),
      'format' => 'raw',
      'value' => static function (Salmon2 $model, DetailView $widget): string {
        $labels = [];
        $isCleared = $model->getIsCleared(); // true | false | null
        if ($isCleared === true) {
          $labels[] = Label::widget([
            'color' => 'success',
            'content' => Yii::t('app-salmon2', 'Cleared'),
          ]);
        } elseif ($isCleared === false) {
          $labels[] = Label::widget([
            'color' => 'danger',
            'content' => Yii::t('app-salmon2', 'Failed in wave {waveNumber}', [
              'waveNumber' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asInteger(($model->clear_waves ?? 0) + 1),
            ]),
          ]);
          if ($model->fail_reason_id !== null) {
            $labels[] = Label::widget([
              'color' => 'warning',
              'content' => Yii::t('app-salmon2', $model->failReason->name ?? ''),
            ]);
          }
        }
        return implode(' ', $labels);
      },
    ],
    [
      'label' => Yii::t('app', 'Title'),
      'format' => 'raw',
      'value' => static function (Salmon2 $model, DetailView $widget): ?string {
        if ($model->title_before_id === null && $model->title_after_id === null) {
          return null;
        }

        $fmt = static function (?SalmonTitle2 $title, ?int $exp) use ($widget): string {
          if ($title === null) {
            return '?';
          }

          return trim(implode(' ', [
            Yii::t('app-salmon-title2', $title->name),
            $exp === null ? '' : TypeHelper::instanceOf($widget->formatter, Formatter::class)->asInteger($exp),
          ]));
        };

        return vsprintf('%1$s %3$s %2$s', [
          Html::encode($fmt($model->titleBefore, $model->title_before_exp)),
          Html::encode($fmt($model->titleAfter, $model->title_after_exp)),
          Html::tag('span', '', ['class' => 'fas fa-arrow-right']),
        ]);
      },
    ],
    [
      'attribute' => 'danger_rate',
      'format' => 'raw',
      'value' => function (Salmon2 $model, DetailView $widget) use ($user): ?string {
        if ($model->danger_rate === null) {
          return null;
        }
        $parts = [];
        $parts[] = Progress::widget([
          'percent' => min(100, $model->danger_rate * 100 / 200),
          'label' => $model->danger_rate,
          'barOptions' => ['class' => 'progress-bar progress-bar-danger'],
          // options
        ]);
        $this->registerCss("#{$widget->id} .progress{margin-bottom:0}");

        $quota = $model->quota;
        if (($quota ?? []) !== []) {
          $parts[] = Html::encode(sprintf(
            '(%s)',
            Yii::t('app-salmon2', 'Quota: {wave1} - {wave2} - {wave3}', [
              'wave1' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asInteger($quota[0]),
              'wave2' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asInteger($quota[1]),
              'wave3' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asInteger($quota[2]),
            ]),
          ));
        }

        $graph = SalmonHazardHistory::widget([
            'user' => $user,
            'current' => $model,
        ]);
        if ($graph !== '') {
            $parts[] = $graph;
        }

        return implode(' ', $parts);
      },
    ],
    [
      'attribute' => 'link_url',
      'format' => 'url',
    ],
    [
      'attribute' => 'shift_period',
      'format' => 'raw',
      'value' => static function (Salmon2 $model, DetailView $widget): ?string {
        $schedule = SalmonSchedule2::find()
            ->andWhere(['and',
                ['<=', 'start_at', $model->start_at],
                ['>', 'end_at', $model->start_at],
            ])
            ->limit(1)
            ->one();

        if ($schedule === null) {
          // 正規のスケジュールデータが見つからない場合、
          // 持っているデータを元になんとなく表示する
          $period = $model->shift_period;
          if ($period === null) {
            return null;
          }

          [$periodStart, ] = BattleHelper::periodToRange2($period);
          return Yii::t('app-salmon2', 'From {shiftStart}', [
            'shiftStart' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asTimestampColumn($periodStart, false),
          ]);
        }

        // 正規のスケジュールデータから表示する
        return implode(' ', [
          Yii::t('app-salmon2', 'From {shiftStart} to {shiftEnd}', [
            'shiftStart' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asTimestampColumn($schedule->start_at, false),
            'shiftEnd' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asTimestampColumn($schedule->end_at, false),
          ]),
          Html::a(
            (string)FA::fas('calendar-day')->fw(),
            ['salmon/index',
              'screen_name' => $model->user->screen_name,
              'filter' => [
                'filter' => sprintf('rotation:%d', $schedule->period),
              ],
            ],
            [
              'class' => 'auto-tooltip',
              'title' => Yii::t('app', 'Search {from} - {to}', [
                'from' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asDatetime($schedule->start_at, 'short'),
                'to' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->asDatetime($schedule->end_at, 'short'),
              ]),
            ],
          ),
        ]);
      },
    ],
    [
      'attribute' => 'start_at',
      'format' => 'timestampColumn',
    ],
    [
      'attribute' => 'end_at',
      'format' => 'timestampColumn',
    ],
    [
      'attribute' => 'created_at',
      'format' => 'timestampColumn',
    ],
    [
      'attribute' => 'agent_id',
      'format' => 'raw',
      'value' => static function (Salmon2 $model, DetailView $widget): ?string {
        if ($model->agent === null) {
          return null;
        }
        return implode(' / ', [
          !TypeHelper::isBlank($model->agent->productUrl)
            ? Html::a(
              Html::encode($model->agent->name),
              $model->agent->productUrl,
              ['target' => '_blank', 'rel' => 'nofollow'],
            )
            : Html::encode($model->agent->name),
          !TypeHelper::isBlank($model->agent->versionUrl)
            ? Html::a(
              Html::encode($model->agent->version),
              $model->agent->versionUrl,
              ['target' => '_blank', 'rel' => 'nofollow'],
            )
            : Html::encode($model->agent->version),
        ]);
      },
    ],
    [
      'attribute' => 'note',
      'format' => 'ntext',
    ],
    [
      'attribute' => 'private_note',
      'format' => 'raw',
      'value' => static function (Salmon2 $model, DetailView $widget): ?string {
        if (TypeHelper::isBlank($model->private_note)) {
          return null;
        }

        if (Yii::$app->user->getIdentity()?->id !== $model->user_id) {
          return null;
        }

        return PrivateNote::widget([
          'text' => $model->private_note,
          'formatter' => $widget->formatter,
        ]);
      },
    ],
  ],

  // Override \yii\widgets\DetailView::renderAttribute() to skip empty cell
  // https://github.com/yiisoft/yii2/blob/558cd482d8a0525fceec8646ea20ccc9b7c3fdf4/framework/widgets/DetailView.php#L167-L187
  'template' => static function (array $attribute, int $index, DetailView $widget): string {
    $format = $attribute['format'];
    if (!is_string($format) && !is_array($format) && !$format instanceof Closure) {
      throw new LogicException('Unexpected format');
    }
    $value = TypeHelper::instanceOf($widget->formatter, Formatter::class)->format($attribute['value'], $format);
    if ($value === '') {
      return '';
    }

    $captionOptions = Html::renderTagAttributes(
      TypeHelper::array(ArrayHelper::getValue($attribute, 'captionOptions', [])),
    );
    $contentOptions = Html::renderTagAttributes(
      TypeHelper::array(ArrayHelper::getValue($attribute, 'contentOptions', [])),
    );
    return strtr('<tr><th{captionOptions}>{label}</th><td{contentOptions}>{value}</td></tr>', [
      '{label}' => TypeHelper::string($attribute['label']),
      '{value}' => $value,
      '{captionOptions}' => $captionOptions,
      '{contentOptions}' => $contentOptions,
    ]);
  },
]);

$this->registerCss(implode('', [
  "#{$widget->id} th{width:15em}",
  "@media(max-width:30em){#{$widget->id} th{width:auto}}",
]));

echo $widget->run();
