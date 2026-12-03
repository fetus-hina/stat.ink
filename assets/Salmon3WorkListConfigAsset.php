<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class Salmon3WorkListConfigAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'salmon3-work-list-config.js',
    ];
    #[Override]
    public $depends = [
        JqueryAsset::class,
        TableResponsiveForceAsset::class,
    ];
}
