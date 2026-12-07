<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\AutoTooltipAsset;
use app\components\helpers\Battle3EntireStatsHelper;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\enums\EntireStatsExclusionReason3;
use app\models\Battle3;
use yii\bootstrap\Html;
use yii\web\View;

return [
  'label' => Yii::t('app', 'Stats'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): string {
    $tooltip = static function (string $html, string ...$lines): string {
      AutoTooltipAsset::register(TypeHelper::instanceOf(Yii::$app->view, View::class));
      return Html::tag('abbr', $html, [
        'class' => 'auto-tooltip',
        'data' => ['html' => 'true'],
        'title' => implode('<br>', array_map(Html::encode(...), $lines)),
      ]);
    };

    $lobby = $model->lobby;
    $weapon = $model->weapon;
    $map = $model->map;
    $result = $model->result;
    if ($lobby === null || $weapon === null || $map === null || $result === null) {
      return implode('', [
        Html::tag('span', Icon::no(), ['class' => 'text-danger']),
        $tooltip(
          Html::encode(Yii::t('app-battle', 'Incomplete Data')),
          Yii::t('app-battle', 'The following data is missing:'),
          ...array_filter([
            $lobby !== null ? null : Yii::t('app', 'Lobby'),
            $weapon !== null ? null : Yii::t('app', 'Weapon'),
            $map !== null ? null : Yii::t('app', 'Stage'),
            $result !== null ? null : Yii::t('app-results', 'Result'),
          ], static fn (mixed $v): bool => !TypeHelper::isBlank($v)),
        ),
      ]);
    }

    if ($lobby->key === 'private') {
      return implode('', [
        Html::tag('span', Icon::no(), ['class' => 'text-danger']),
        Html::encode(Yii::t('app-lobby3', 'Private Battle')),
      ]);
    }

    if (!$result->aggregatable) {
      return implode('', [
        Html::tag('span', Icon::no(), ['class' => 'text-danger']),
        Html::encode(Yii::t('app-results', $result->name)),
      ]);
    }

    if ($model->has_disconnect) {
      return implode('', [
        Html::tag('span', Icon::no(), ['class' => 'text-danger']),
        Html::encode(Yii::t('app-battle', 'Disconnected')),
      ]);
    }

    $f = static function (string $label, bool $value, EntireStatsExclusionReason3 ...$reasons) use ($tooltip): string {
      $text = Html::encode(Yii::t('yii', $value ? 'Yes' : 'No'));
      if ($reasons !== []) {
        $text = $tooltip(
          $text,
          ...array_map(
            static fn (EntireStatsExclusionReason3 $reason): string => $reason->label(),
            $reasons,
          ),
        );
      }

      return vsprintf('%s: %s%s', [
        Html::encode($label),
        $value
          ? Html::tag('span', Icon::yes(), ['class' => 'text-success'])
          : Html::tag('span', Icon::no(), ['class' => 'text-danger']),
        $text,
      ]);
    };

    $usedInEntire = $model->is_automated && $model->use_for_entire;
    return implode('<br>', [
      $f(Yii::t('app-battle', 'Automated'), $model->is_automated),
      $f(
        Yii::t('app-battle', 'Used in global stats'),
        $usedInEntire,
        ...($usedInEntire ? [] : Battle3EntireStatsHelper::getExclusionReasons($model)),
      ),
    ]);
  },
];
