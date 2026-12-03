<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class FlexboxAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/flexbox';
    #[Override]
    public $js = [
    ];
    #[Override]
    public $css = [
        'flexbox.css',
    ];
    #[Override]
    public $depends = [
        AppAsset::class,
    ];
}
