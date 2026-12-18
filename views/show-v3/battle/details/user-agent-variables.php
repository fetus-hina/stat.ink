<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\AgentVariable3;
use app\models\Battle3;
use yii\bootstrap\Html;

return [
  'label' => Yii::t('app', 'Extra Data'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): ?string {
    $list = $model->variables;
    if ($list === []) {
      return null;
    }

    usort($list, static fn (AgentVariable3 $a, AgentVariable3 $b): int => strnatcmp($a->key, $b->key));

    return Html::tag(
      'table',
      Html::tag(
        'tbody',
        implode('', array_map(
          static fn (AgentVariable3 $model): string => Html::tag(
            'tr',
            implode('', [
              Html::tag('th', Html::encode(Yii::t('app-ua-vars', $model->key))),
              Html::tag('td', Html::encode(Yii::t('app-ua-vars-v', $model->value))),
            ]),
          ),
          $list,
        )),
      ),
      [
        'class' => 'table',
        'style' => 'margin-bottom:0',
      ],
    );
  },
];
