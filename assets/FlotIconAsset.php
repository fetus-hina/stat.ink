<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class FlotIconAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/flot-graph-icon';
    #[Override]
    public $js = [
        'jquery.flot.icon.js',
    ];
    #[Override]
    public $depends = [
        'jp3cki\yii2\flot\FlotAsset',
    ];
}
