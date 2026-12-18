<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\userMiniInfo\items;

use Yii;
use app\components\helpers\KillRatio;
use app\models\UserStat3;

return [
    'label' => Yii::t('app-results', 'Kill Ratio'),
    'value' => static function (UserStat3 $model): string {
        if ($model->agg_battles < 1) {
            return Yii::t('app', 'N/A');
        }

        $ratio = KillRatio::fromCounts($model->kills, $model->deaths);
        return $ratio === null ? Yii::t('app', 'N/A') : Yii::$app->formatter->asDecimal($ratio, 2);
    },
];
