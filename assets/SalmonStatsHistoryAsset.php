<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\flot\FlotAsset;
use jp3cki\yii2\flot\FlotTimeAsset;
use yii\bootstrap\BootstrapAsset;
use yii\bootstrap\BootstrapPluginAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class SalmonStatsHistoryAsset extends AssetBundle
{
    /**
     * @var string
     */
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    /**
     * @var list<string>
     */
    #[Override]
    public $js = [
        'salmon-stats-history.js',
    ];

    /**
     * @var list<class-string<AssetBundle>>
     */
    #[Override]
    public $depends = [
        ApiFetchAsset::class,
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
        ColorSchemeAsset::class,
        FlotAsset::class,
        FlotTimeAsset::class,
        IntlPolyfillAsset::class,
        JqueryAsset::class,
    ];
}
