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
 * Names the methods that the model declares itself, which hide those of the trait: rules() overrides that of the
 * base class, and getUserLabels() may be a relation
 */
#[InjectTo(['app\models\OwnMethod'])]
#[ExternalRules(ExternalRules::APPEND, 'rules')]
#[ExternalLabels(ExternalLabels::MERGE, 'getUserLabels')]
trait OwnMethodRulesTrait
{
    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    private function getUserLabels(): array
    {
        return [];
    }
}
