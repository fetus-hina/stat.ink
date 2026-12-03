<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Salmon3;
use app\models\User;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\i18n\Formatter;
use yii\web\View;
use yii\widgets\DetailView;

/**
 * @var Salmon3 $model
 * @var View $this
 */

echo DetailView::widget([
  'model' => $model,
  'id' => 'battle',
  'options' => [
    'class' => ['table', 'table-striped'],
  ],
  'template' => static function (array $attribute, $index, DetailView $widget): ?string {
    if ($attribute['value'] === null) {
      return null;
    }
    $format = $attribute['format'];
    if (!is_string($format) && !is_array($format) && !$format instanceof Closure) {
      throw new LogicException('Unexpected format');
    }
    $captionOptions = Html::renderTagAttributes(
      TypeHelper::array(ArrayHelper::getValue($attribute, 'captionOptions', [])),
    );
    $contentOptions = Html::renderTagAttributes(
      TypeHelper::array(ArrayHelper::getValue($attribute, 'contentOptions', [])),
    );
    return strtr(
      '<tr><th{captionOptions}>{label}</th><td{contentOptions}>{value}</td></tr>',
      [
        '{label}' => $attribute['label'],
        '{value}' => TypeHelper::instanceOf($widget->formatter, Formatter::class)->format($attribute['value'], $format),
        '{captionOptions}' => $captionOptions,
        '{contentOptions}' =>  $contentOptions,
      ],
    );
  },
  'attributes' => [
    require __DIR__ . '/details/schedule.php',
    require __DIR__ . '/details/map.php',
    require __DIR__ . '/details/hazard-level.php',
    require __DIR__ . '/details/king-smell.php',
    require __DIR__ . '/details/result.php',
    require __DIR__ . '/details/title.php',
    require __DIR__ . '/details/job-point.php',
    require __DIR__ . '/details/salmon-eggs.php',
    require __DIR__ . '/details/fish-scales.php',
    require __DIR__ . '/details/link-url.php',
    require __DIR__ . '/details/scenario.php',
    require __DIR__ . '/details/start-at.php',
    require __DIR__ . '/details/end-at.php',
    require __DIR__ . '/details/created-at.php',
    require __DIR__ . '/details/user-agent.php',
    require __DIR__ . '/details/user-agent-variables.php',
    require __DIR__ . '/details/public-note.php',
    require __DIR__ . '/details/private-note.php',
    require __DIR__ . '/details/game-version.php',
  ],
]);
