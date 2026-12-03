<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class BootstrapIconsAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/vendor/twbs/bootstrap-icons/font';
    #[Override]
    public $css = [
        'bootstrap-icons.css',
    ];
}
