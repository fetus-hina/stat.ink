<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\jqueryColor\JqueryColorAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class UserStatSplatfestAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'user-stat-splatfest.js',
    ];
    #[Override]
    public $depends = [
        ChartJsAsset::class,
        ColorSchemeAsset::class,
        JqueryAsset::class,
        JqueryColorAsset::class,
        LuxonAsset::class,
    ];
}
