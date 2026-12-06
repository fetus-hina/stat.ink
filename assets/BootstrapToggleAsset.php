<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class BootstrapToggleAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/bootstrap-toggle';
    #[Override]
    public $js = [
        'js/bootstrap-toggle.min.js',
    ];
    #[Override]
    public $css = [
        'css/bootstrap-toggle.min.css',
    ];
    #[Override]
    public $depends = [
        'yii\bootstrap\BootstrapAsset',
        'yii\web\JqueryAsset',
    ];
}
