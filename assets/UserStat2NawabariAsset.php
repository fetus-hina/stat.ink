<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\flot\FlotAsset;
use yii\web\AssetBundle;

final class UserStat2NawabariAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'user-stat-2-nawabari-inked.js',
        'user-stat-2-nawabari-stats.js',
        'user-stat-2-nawabari-winpct.js',

        // 必ず最後に
        'user-stat-2-nawabari-runner.js',
    ];
    #[Override]
    public $depends = [
        AppAsset::class,
        BootstrapIconsAsset::class,
        FlotAsset::class,
    ];
}
