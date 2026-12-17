<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\ExternalLabels;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;

/**
 * Comes before RulesTrait by name, so its methods come first
 */
#[InjectTo(['app\models\Rules'])]
#[ExternalRules(ExternalRules::APPEND, 'moreRules')]
#[ExternalLabels(ExternalLabels::MERGE, 'moreLabels')]
trait MoreRulesTrait
{
    /**
     * @return list<array<mixed>>
     */
    private function moreRules(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    private function moreLabels(): array
    {
        return [];
    }
}
