<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use Override;

final class PostHeadgearForm extends BaseGearForm
{
    #[Override]
    public function getType(): string
    {
        return 'headgear';
    }
}
