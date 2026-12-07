<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class ChartJsLuxonAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@npm/chartjs-adapter-luxon/dist';

    #[Override]
    public $js = [
        'chartjs-adapter-luxon.umd.min.js',
    ];

    #[Override]
    public $depends = [
        ChartJsAsset::class,
        LuxonAsset::class,
    ];
}
