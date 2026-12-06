<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\bootstrap\BootstrapPluginAsset;
use yii\web\AssetBundle;
use yii\web\YiiAsset;

final class CreateBattle3Asset extends AssetBundle
{
    /**
     * @var string
     */
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    /**
     * @var string[]
     */
    #[Override]
    public $js = [
        'create-battle3.js',
    ];

    /**
     * @var string[]
     * @phpstan-var class-string<AssetBundle>[]
     */
    #[Override]
    public $depends = [
        BootstrapPluginAsset::class,
        YiiAsset::class,
    ];
}
