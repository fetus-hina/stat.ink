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

final class TimezoneDialogAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    #[Override]
    public $js = [
        'timezone-dialog.js',
    ];

    #[Override]
    public $depends = [
        ApiFetchAsset::class,
        BootstrapAsset::class,
        FontAwesomeAsset::class,
        JqueryAsset::class,
    ];
}
