<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage\month;

use app\models\Rule;

/**
 * The stages of a rule in a month
 */
final readonly class RuleMaps
{
    /**
     * @param list<MapCount> $maps The most frequent stages first
     */
    public function __construct(
        public Rule $rule,
        public array $maps,
    ) {
    }
}
