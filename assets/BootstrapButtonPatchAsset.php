<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\bootstrap\BootstrapPluginAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

/**
 * Mitigation for CVE-2024-6485 (Bootstrap 3 button plugin XSS)
 */
final class BootstrapButtonPatchAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'bootstrap-button-patch.js',
    ];
    #[Override]
    public $depends = [
        BootstrapPluginAsset::class,
        JqueryAsset::class,
    ];
}
