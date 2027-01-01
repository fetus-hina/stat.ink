<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets\zxcvbn;

use Override;

final class ZxcvbnLanguageEsEsAsset extends ZxcvbnAsset
{
    #[Override]
    public $sourcePath = '@node/@zxcvbn-ts/language-es-es/dist';
}
