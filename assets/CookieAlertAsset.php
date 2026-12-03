<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\bootstrap\BootstrapAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class CookieAlertAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $css = [
        'cookiealert.css',
    ];
    #[Override]
    public $js = [
        'cookiealert.js',
    ];
    #[Override]
    public $depends = [
        BootstrapAsset::class,
        JqueryAsset::class,
    ];
}
