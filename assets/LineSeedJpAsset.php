<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class LineSeedJpAsset extends AssetBundle
{
    #[Override]
    public $css = [
        'https://fonts.stats.ink/lineseedjp/lineseedjp-otf-bd.min.css',
        'https://fonts.stats.ink/lineseedjp/lineseedjp-otf-rg.min.css',
    ];
}
