<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\knockout;

use app\actions\entire\KeyName;

/**
 * The knockouts on a stage, by the mode
 */
final readonly class MapKnockouts
{
    /**
     * @param KeyName $map The key and the translated name of the stage
     * @param array<string, KnockoutCount> $rules By the key of the mode
     */
    public function __construct(
        public KeyName $map,
        public array $rules,
    ) {
    }
}
