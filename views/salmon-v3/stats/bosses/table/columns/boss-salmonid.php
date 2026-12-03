<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\bosses\BossStats;
use app\components\widgets\Icon;
use app\models\SalmonBoss3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<string, SalmonBoss3> $bosses
 * @var array<string, BossStats> $stats
 */

return [
  'contentOptions' => static function (BossStats $row) use ($bosses): array {
    $key = $row->boss_key;
    $boss = $bosses[$key] ?? null;
    if (!$boss instanceof SalmonBoss3) {
      return [];
    }

    return [
      'data' => [
        'sort-value' => Yii::t('app-salmon-boss3', $boss->name),
      ],
    ];
  },
  'encodeLabel' => false,
  'format' => 'raw',
  'headerOptions' => [
    'class' => 'text-center',
    'data' => [
      'sort' => 'string',
      'sort-default' => 'asc',
    ],
  ],
  'label' => Html::tag(
    'span',
    Html::encode(Yii::t('app-salmon3', 'Boss Salmonid')),
    ['class' => 'd-none d-md-inline'],
  ),
  'value' => static function (BossStats $row) use ($bosses): string {
    $key = $row->boss_key;
    $boss = $bosses[$key] ?? null;
    return $boss instanceof SalmonBoss3
      ? implode(' ', [
        Icon::s3BossSalmonid($boss),
        Html::encode(Yii::t('app-salmon-boss3', $boss->name)),
      ])
      : '(' . Html::encode($key) . ')';
  },
];
