<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class DsegAsset extends AssetBundle
{
    #[Override]
    public $css = [
        'https://fonts.stats.ink/dseg/dseg7-classic.min.css',
    ];
}
