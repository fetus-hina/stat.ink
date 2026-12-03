<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\PhotoSwipeAsset;
use app\models\BattleImage2;
use yii\bootstrap\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * @var (BattleImage2|null)[] $images
 * @var View $this
 */

$parts = array_filter(
  array_map(
    static function ($image) : ?string {
      if (!$image || !$image->url) {
        return null;
      }
      return Html::tag(
        'div',
        Html::a(
          Html::img(
            $image->url,
            ['style' => [
              'width' => '100%',
              'height' => 'auto',
            ]],
          ),
          $image->url,
        ),
        ['class' => 'col-xs-12 col-md-6 image-container'],
      );
    },
    $images,
  ),
  static fn (?string $html) : bool => $html !== null,
);

if ($parts) {
  PhotoSwipeAsset::register($this);
  echo Html::tag(
    'div',
    implode('', array_slice($parts, 0, 2)),
    [
      'class' => 'row',
      'data-pswp' => '',
    ],
  );
}
