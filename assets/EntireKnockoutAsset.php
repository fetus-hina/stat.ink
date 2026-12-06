<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\flot\FlotAsset;
use jp3cki\yii2\flot\FlotPieAsset;
use jp3cki\yii2\flot\FlotResizeAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class EntireKnockoutAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'knockout.js',
    ];
    #[Override]
    public $css = [
        'knockout.css',
    ];
    #[Override]
    public $depends = [
        ColorSchemeAsset::class,
        FlotAsset::class,
        FlotPieAsset::class,
        FlotResizeAsset::class,
        JqueryAsset::class,
    ];
}
