<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class PhotoSwipeCoreAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/photoswipe/dist';

    #[Override]
    public $js = [
        'umd/photoswipe.umd.min.js',
        'umd/photoswipe-lightbox.umd.min.js',
    ];

    #[Override]
    public $css = [
        'photoswipe.css',
    ];
}
