<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class BattleListAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'battle-list.js',
        'battle-list-config.js',
    ];
    #[Override]
    public $depends = [
        AppAsset::class,
        JqueryAsset::class,
        TableResponsiveForceAsset::class,
    ];
}
