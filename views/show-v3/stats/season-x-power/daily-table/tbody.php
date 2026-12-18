<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\seasonXPower\DailyXPower;
use app\components\helpers\TypeHelper;
use app\models\Rule3;
use app\models\Season3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 *
 * @var list<DailyXPower> $dailyData
 * @var Rule3[] $rules
 * @var Season3 $season,
 * @var User $user
 * @var View $this
 */

$tz = new DateTimeZone('Etc/UTC');
$tStart = new DateTimeImmutable($season->start_at)->setTimezone($tz);
$tEnd = new DateTimeImmutable($season->end_at)->setTimezone($tz);
$tInterval = new DateInterval('P1D');

// format-pattern string for "month and day"
$dateFormat = TypeHelper::nonEmptyStringOrNull(
  IntlDatePatternGenerator::create(Yii::$app->getLocale())?->getBestPattern('MMM d'),
) ?? 'd MMM';

$data = DailyXPower::indexByDateAndRule($dailyData);

?>
<tbody>
<?php for ($date = $tStart; $date < $tEnd; $date = $date->add($tInterval)) { ?>
  <?= Html::tag(
    'tr',
    implode('', [
      Html::tag(
        'td',
        Html::tag(
          'time',
          Yii::$app->formatter->asDate($date, $dateFormat),
          ['datetime' => $date->format('Y-m-d')],
        ),
        ['class' => 'text-center'],
      ),
      Html::tag(
        'td',
        Html::tag(
          'time',
          Yii::$app->formatter->asDate($date, 'cccccc'),
          ['datetime' => $date->format('Y-m-d')],
        ),
        ['class' => 'text-center'],
      ),
      implode('', array_map(
        fn (Rule3 $rule): string => $this->render('tbody/rule', [
          'data' => $data[$date->format('Y-m-d')][$rule->id] ?? null,
          'date' => $date,
          'rule' => $rule,
          'season' => $season,
          'user' => $user,
        ]),
        $rules,
      )),
    ]),
    [
      'class' => sprintf('bg-dow-%s', $date->format('N')),
    ],
  ) . "\n" ?>
<?php } ?>
</tbody>
