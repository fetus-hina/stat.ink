<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class FontAwesomeAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/@fortawesome/fontawesome-free';
    #[Override]
    public $css = [
        'css/all.min.css',
    ];
    #[Override]
    public $publishOptions = [
        'only' => [
            'css/*',
            'webfonts/*',
        ],
    ];
}
