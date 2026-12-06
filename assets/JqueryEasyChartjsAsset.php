<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class JqueryEasyChartjsAsset extends AssetBundle
{
    /**
     * @var string
     */
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    /**
     * @var string[]
     */
    #[Override]
    public $js = [
        'jquery.easy-chartjs.js',
    ];

    /**
     * @var class-string<AssetBundle>[]
     */
    #[Override]
    public $depends = [
        ChartJsAsset::class,
        JqueryAsset::class,
    ];
}
