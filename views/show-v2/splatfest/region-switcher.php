<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Region2;
use app\models\User;
use app\models\UserStatSplatfest2Form;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var UserStatSplatfest2Form $input
 * @var Region2 $region
 * @var Region2[] $regions
 */

$this->registerJs(sprintf(
  '$(%s).change(function(){location.href=$("option:selected",this).data("url")});',
  Json::encode('#region-filter'),
));

?>
<nav class="mb-2 form-inline">
  <div class="form-group mb-0">
    <label for="region-filter">
      <?= Html::encode(Yii::t('app-show-v2', 'Splatfest Region:')) . "\n" ?>
    </label>
    <select id="region-filter" class="form-control">
      <?= Html::tag(
        'option',
        Html::encode(Yii::t('app-show-v2', 'Guess the region')),
        [
          'data-url' => Url::to(
            ['show-v2/user-stat-splatfest',
              'screen_name' => $user->screen_name,
            ],
            true,
          ),
        ],
      ) . "\n" ?>
      <?= implode('', array_map(
        static fn (Region2 $next): string => Html::tag(
          'option',
          Html::encode(Yii::t('app-region', $next->name)),
          [
            'data-url' => Url::to(
              ['show-v2/user-stat-splatfest',
                'screen_name' => $user->screen_name,
                'region' => $next->key,
              ],
              true,
            ),
            'selected' => $next->key === $input->region,
          ],
        ),
        $regions,
      )) . "\n" ?>
    </select>
<?php if (TypeHelper::isBlank($input->region)) { ?>
    <span>
      <?= Html::encode(Yii::t('app-show-v2', 'Guessed:')) . "\n" ?>
      <?= Html::encode(Yii::t('app-region', $region->name)) . "\n" ?>
    </span>
<?php } ?>
  </div>
</nav>
