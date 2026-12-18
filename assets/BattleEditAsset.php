<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\YiiAsset;

final class BattleEditAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    #[Override]
    public $js = [
        'battle-edit.js',
    ];

    #[Override]
    public $depends = [
        ApiFetchAsset::class,
        YiiAsset::class,
    ];
}
