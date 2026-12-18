<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\IPHelper;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveRecord;

final class RemotePortBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        ActiveRecord::EVENT_BEFORE_INSERT => [ 'remote_port' ],
    ];

    #[Override]
    protected function getValue($event): ?int
    {
        return IPHelper::getRemotePort();
    }
}
