<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\enums\PasskeyAaguidSource;
use app\models\PasskeyAaguid;

use function array_column;

#[InjectTo([PasskeyAaguid::class])]
#[ExternalRules(ExternalRules::APPEND, 'sourceRules')]
trait PasskeyAaguidTrait
{
    /**
     * @return list<array<mixed>>
     */
    private function sourceRules(): array
    {
        return [
            [['source'], 'in',
                'range' => array_column(PasskeyAaguidSource::cases(), 'value'),
            ],
        ];
    }
}
