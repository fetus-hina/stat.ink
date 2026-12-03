<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class ChartJsErrorBarsAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@npm/chartjs-chart-error-bars/build';
    #[Override]
    public $js = [
        'index.umd.min.js',
    ];
    #[Override]
    public $depends = [
        ChartJsAsset::class,
    ];
}
