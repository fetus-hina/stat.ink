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

#[InjectTo(['app\models\TwoReplaces'])]
#[ExternalRules(ExternalRules::REPLACE, 'otherRules')]
#[ExternalLabels(ExternalLabels::REPLACE, 'otherLabels')]
trait SecondReplacedRulesTrait
{
    /**
     * @return list<array<mixed>>
     */
    private function otherRules(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    private function otherLabels(): array
    {
        return [];
    }
}
