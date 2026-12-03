<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use jp3cki\yii2\flot\FlotAsset;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;
use yii\web\YiiAsset;

final class BattleTimelineAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'battle-smooth.js',
        'battle-timeline.js',
    ];
    #[Override]
    public $depends = [
        AppAsset::class,
        FlotAsset::class,
        FlotIconAsset::class,
        Hsv2rgbAsset::class,
        JqueryAsset::class,
        YiiAsset::class,
    ];
}
