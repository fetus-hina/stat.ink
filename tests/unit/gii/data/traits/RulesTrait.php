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

#[InjectTo(['app\models\Rules', 'app\models\ReplaceAndAppend', 'app\models\ReplaceAndMerge'])]
#[ExternalRules(ExternalRules::APPEND, 'emailRules')]
#[ExternalRules(ExternalRules::PREPEND, 'trimRules')]
#[ExternalLabels(ExternalLabels::MERGE, 'translatedLabels')]
trait RulesTrait
{
    /**
     * @return list<array<mixed>>
     */
    private function trimRules(): array
    {
        return [[['name'], 'trim']];
    }

    /**
     * @return list<array<mixed>>
     */
    private function emailRules(): array
    {
        return [[['email'], 'email']];
    }

    /**
     * @return array<string, string>
     */
    private function translatedLabels(): array
    {
        return ['name' => 'Name'];
    }
}
