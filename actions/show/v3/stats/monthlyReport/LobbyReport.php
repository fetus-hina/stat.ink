<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use app\models\Lobby3;

/**
 * The battles of a month in a lobby, by rule
 */
final readonly class LobbyReport
{
    /**
     * @param list<RuleReport> $rules
     */
    public function __construct(
        public Lobby3 $lobby,
        public array $rules,
    ) {
    }
}
