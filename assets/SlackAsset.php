<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;
use yii\web\YiiAsset;

final class SlackAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/slack';

    #[Override]
    public $js = [
        'slack.js',
    ];

    #[Override]
    public $depends = [
        ApiFetchAsset::class,
        BootstrapToggleAsset::class,
        JqueryAsset::class,
        YiiAsset::class,
    ];
}
