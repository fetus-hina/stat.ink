<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class OsLogosAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/os-logos/logos';
}
