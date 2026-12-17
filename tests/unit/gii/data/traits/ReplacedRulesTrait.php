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

#[InjectTo([
    'app\models\ReplacedRules',
    'app\models\TwoReplaces',
    'app\models\ReplaceAndAppend',
    'app\models\ReplaceAndMerge',
])]
#[ExternalRules(ExternalRules::REPLACE, 'allRules')]
#[ExternalLabels(ExternalLabels::REPLACE, 'allLabels')]
trait ReplacedRulesTrait
{
    /**
     * @return list<array<mixed>>
     */
    private function allRules(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    private function allLabels(): array
    {
        return [];
    }
}
