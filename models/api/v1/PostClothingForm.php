<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;

final class PostClothingForm extends BaseGearForm
{
    #[Override]
    public function getType(): string
    {
        return 'clothing';
    }
}
