<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class NoDependedAppAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [];
    #[Override]
    public $css = [];
    #[Override]
    public $depends = [];
}
