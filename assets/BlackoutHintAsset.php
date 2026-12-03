<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class BlackoutHintAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $css = [
        'blackout-hint.css',
    ];
    #[Override]
    public $js = [
        'blackout-hint.js',
    ];
    #[Override]
    public $depends = [
        'yii\web\JqueryAsset',
        'yii\bootstrap\BootstrapAsset',
        FontAwesomeAsset::class,
    ];
}
