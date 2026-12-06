<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class ChartJsDataLabelsAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@npm/chartjs-plugin-datalabels/dist';
    #[Override]
    public $js = [
        'chartjs-plugin-datalabels.min.js',
    ];
    #[Override]
    public $depends = [
        ChartJsAsset::class,
    ];
}
