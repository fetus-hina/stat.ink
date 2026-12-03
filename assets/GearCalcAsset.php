<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class GearCalcAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/gears';
    #[Override]
    public $js = [
        'calc.js',
    ];
}
