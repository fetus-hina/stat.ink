<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Slack;
use app\models\User;

/**
 * Tells whether the users have the integrations with the other services
 *
 * @property-read bool $isSlackIntegrated
 * @property-read bool $isOstatusIntegrated
 */
#[InjectTo([User::class])]
trait UserIntegrationTrait
{
    public function getIsSlackIntegrated(): bool
    {
        return Slack::find()
            ->andWhere([
                'user_id' => $this->id,
                'suspended' => false,
            ])
            ->exists();
    }

    public function getIsOstatusIntegrated(): bool
    {
        return false;
    }
}
