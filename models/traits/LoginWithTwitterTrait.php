<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\LoginWithTwitter;

use function mb_substr;
use function sprintf;
use function trim;

#[InjectTo([LoginWithTwitter::class])]
#[ExternalRules(ExternalRules::PREPEND, 'normalizeRules')]
#[ExternalRules(ExternalRules::APPEND, 'formatRules')]
trait LoginWithTwitterTrait
{
    /**
     * Trims the values, and gives the name that fits in the column, or the screen name for an empty one
     *
     * @return list<array<mixed>>
     */
    private function normalizeRules(): array
    {
        return [
            [['user_id', 'twitter_id', 'screen_name', 'name'], 'trim'],
            [['name'], 'filter',
                'filter' => function (mixed $value): string {
                    $value = trim(mb_substr(TypeHelper::stringOrEmpty($value), 0, 32, 'UTF-8'));
                    return $value === ''
                        ? sprintf('@%s', $this->screen_name)
                        : $value;
                },
            ],
        ];
    }

    /**
     * @return list<array<mixed>>
     */
    private function formatRules(): array
    {
        return [
            [['twitter_id'], 'match', 'pattern' => '/^[0-9]+$/'],
            [['screen_name'], 'match', 'pattern' => '/^[a-zA-Z0-9_]{1,15}$/'],
        ];
    }
}
