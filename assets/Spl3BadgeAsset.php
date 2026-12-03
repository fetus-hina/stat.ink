<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

final class Spl3BadgeAsset extends AssetBundle
{
    /**
     * @var string
     */
    #[Override]
    public $sourcePath = '@app/resources/badge3';

    /**
     * @var array{only: string[]}
     */
    #[Override]
    public $publishOptions = [
        'only' => [
            '*.png',
        ],
    ];
}
