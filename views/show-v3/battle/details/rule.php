<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\Icon;
use app\models\Battle3;
use app\models\Lobby3;
use app\models\Rule3;
use yii\helpers\Html;

$render = static function (Lobby3|Rule3|null $model, string $catalog): string {
  if ($model === null) {
    return Html::encode('?');
  }

  return trim(
    implode(' ', [
      match (true) {
        $model instanceof Lobby3 => Icon::s3Lobby($model),
        $model instanceof Rule3 => Icon::s3Rule($model),
      },
      Html::encode(Yii::t($catalog, $model->name)),
    ]),
  );
};

return [
  'label' => Yii::t('app', 'Mode'),
  'format' => 'raw',
  'value' => static function (Battle3 $model) use ($render): ?string {
    $rule = $model->rule;
    $lobby = $model->lobby;
    if ($rule === null && $lobby === null) {
      return null;
    }

    return trim(
      vsprintf('%s %s', [
        ($rule !== null && $lobby !== null)
          ? Html::a(
            Icon::search(),
            ['/show-v3/user',
              'screen_name' => $model->user->screen_name,
              'f' => [
                'lobby' => $lobby->key,
                'rule' => $rule->key,
              ],
            ],
          )
          : '',
        vsprintf('%s - %s', [
          $render($rule, 'app-rule3'),
          $render($lobby, 'app-lobby3'),
        ]),
      ]),
    );
  },
];
