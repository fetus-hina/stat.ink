<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class FlagIconCssAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@vendor/lipis/flag-icons';
    #[Override]
    public $css = [
        'css/flag-icons.min.css',
    ];
    #[Override]
    public $publishOptions = [
        'only' => [
            'css/*',
            'flags/*/*',
        ],
    ];
}
