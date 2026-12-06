<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class LuxonAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@npm/luxon/build/global';
    #[Override]
    public $js = [
        'luxon.min.js',
    ];
}
