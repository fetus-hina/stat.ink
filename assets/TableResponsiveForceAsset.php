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

final class TableResponsiveForceAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $css = [
        'table-responsive-force.css',
    ];
    #[Override]
    public $depends = [
        BootstrapAsset::class,
    ];
}
