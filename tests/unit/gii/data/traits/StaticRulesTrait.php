<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\ExternalRules;
use app\attributes\InjectTo;

#[InjectTo(['app\models\StaticRules'])]
#[ExternalRules(ExternalRules::APPEND, 'staticRules')]
trait StaticRulesTrait
{
    /**
     * @return list<array<mixed>>
     */
    private static function staticRules(): array
    {
        return [];
    }
}
