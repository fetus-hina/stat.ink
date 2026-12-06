<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\flot\FlotAsset;
use jp3cki\yii2\flot\FlotStackAsset;
use jp3cki\yii2\flot\FlotTimeAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;

final class EntireWeaponsUseAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'weapons-use.js',
    ];
    #[Override]
    public $depends = [
        AppAsset::class,
        FlotAsset::class,
        FlotIconAsset::class,
        FlotStackAsset::class,
        FlotTimeAsset::class,
        JqueryAsset::class,
    ];
}
