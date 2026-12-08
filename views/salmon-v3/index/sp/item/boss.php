<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\Icon;
use app\models\Salmon3;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Salmon3 $model
 * @var View $this
 */

$value = $model->salmonPlayer3s[0]->defeat_boss ?? null;

echo Html::tag(
  'span',
  vsprintf('%s %s', [
    Icon::s3BossSalmonid('bakudan', alt: Yii::t('app-salmon3', 'Bosses defeated')),
    is_int($value)
      ? Html::encode(Yii::$app->formatter->asInteger($value))
      : Html::encode('-'),
  ]),
  ['class' => 'mr-2'],
);
