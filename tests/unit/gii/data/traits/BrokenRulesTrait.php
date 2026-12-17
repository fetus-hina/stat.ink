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
 * Names the methods that it does not declare
 */
#[InjectTo(['app\models\MissingRules', 'app\models\MissingLabels'])]
#[ExternalRules(ExternalRules::APPEND, 'missingRules')]
#[ExternalLabels(ExternalLabels::MERGE, 'missingLabels')]
trait BrokenRulesTrait
{
}
