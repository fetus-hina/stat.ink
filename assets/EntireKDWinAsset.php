<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\jqueryColor\JqueryColorAsset;
use yii\bootstrap\BootstrapAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class EntireKDWinAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $css = [
        'kd-win.css',
    ];
    #[Override]
    public $js = [
        'kd-win.js',
    ];
    #[Override]
    public $depends = [
        BootstrapAsset::class,
        ColorSchemeAsset::class,
        JqueryAsset::class,
        JqueryColorAsset::class,
    ];
}
