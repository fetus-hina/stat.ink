<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets\budoux;

use Override;

final class BudouxWebComponentsJaAsset extends BudouxWebComponentsAsset
{
    #[Override]
    public $js = [
        'https://unpkg.com/budoux/bundle/budoux-ja.min.js',
    ];
}
