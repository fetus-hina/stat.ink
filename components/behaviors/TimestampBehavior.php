<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\db\Now;

final class TimestampBehavior extends \yii\behaviors\TimestampBehavior
{
    #[Override]
    public function init(): void
    {
        parent::init();
        $this->value = new Now();
    }
}
