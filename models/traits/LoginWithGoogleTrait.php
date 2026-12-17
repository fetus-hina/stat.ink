<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\Behavior;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\models\LoginWithGoogle;

#[InjectTo([LoginWithGoogle::class])]
#[Behavior(TimestampBehavior::class)]
#[ExternalRules(ExternalRules::PREPEND, 'trimRules')]
#[ExternalRules(ExternalRules::APPEND, 'formatRules')]
trait LoginWithGoogleTrait
{
    /**
     * @return list<array<mixed>>
     */
    private function trimRules(): array
    {
        return [
            [['user_id', 'google_id', 'email', 'name'], 'trim'],
        ];
    }

    /**
     * @return list<array<mixed>>
     */
    private function formatRules(): array
    {
        return [
            [['google_id'], 'match', 'pattern' => '/^[a-zA-Z0-9_-]{1,64}$/'],
            [['email'], 'email'],
        ];
    }
}
