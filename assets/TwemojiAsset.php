<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class TwemojiAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/@twemoji/api/dist';
    #[Override]
    public $js = [
        'twemoji.min.js',
    ];
}
