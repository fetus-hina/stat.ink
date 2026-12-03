<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;

use function http_build_query;
use function vsprintf;

final class NotoSansMathAsset extends AssetBundle
{
    #[Override]
    public $css = [];

    #[Override]
    public function init(): void
    {
        parent::init();

        $this->css[] = vsprintf('https://fonts.googleapis.com/css2?%s', [
            http_build_query(
                [
                    'family' => 'Noto Sans Math',
                    'display' => 'swap',
                ],
                '',
                '&',
            ),
        ]);
    }
}
