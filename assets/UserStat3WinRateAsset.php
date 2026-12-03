<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class UserStat3WinRateAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'v3-user-stats-win-rate.js',
    ];
    #[Override]
    public $depends = [
        ChartJsAsset::class,
        ChartJsDataLabelsAsset::class,
        ColorSchemeAsset::class,
        JqueryAsset::class,
        PatternomalyAsset::class,
    ];
}
