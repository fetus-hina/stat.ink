<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\flot\FlotAsset;
use jp3cki\yii2\flot\FlotPieAsset;
use jp3cki\yii2\flot\FlotStackAsset;
use jp3cki\yii2\flot\FlotTimeAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class EntireWeaponAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'entire-weapon-based-on-k-or-d.js',
        'entire-weapon-kd-stats.js',
        'entire-weapon-kd-summary.js',
        'entire-weapon-stage.js',
        'entire-weapon-usepct.js',
    ];
    #[Override]
    public $depends = [
        ColorSchemeAsset::class,
        FlotAsset::class,
        FlotPieAsset::class,
        FlotStackAsset::class,
        FlotTimeAsset::class,
        IntlPolyfillAsset::class,
        JqueryAsset::class,
    ];
}
