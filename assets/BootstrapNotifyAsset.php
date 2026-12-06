<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\bootstrap\BootstrapAsset;
use yii\web\AssetBundle;

final class BootstrapNotifyAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/bootstrap-notify';
    #[Override]
    public $js = [
        'bootstrap-notify.min.js',
    ];
    #[Override]
    public $depends = [
        BootstrapAsset::class,
    ];
}
