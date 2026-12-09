<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use app\components\helpers\Battle3WinLoseStats;
use app\models\Lobby3;
use app\models\LobbyGroup3;

/**
 * The battles of a month in a lobby group, including private battles and battles without the rule or the stage
 */
final readonly class GroupReport
{
    /**
     * @param Lobby3|null $firstLobby The first lobby of the group in the details, null when it has none
     * @param Battle3WinLoseStats|null $stats null when the group has no battles
     */
    public function __construct(
        public LobbyGroup3 $group,
        public ?Lobby3 $firstLobby,
        public ?Battle3WinLoseStats $stats,
    ) {
    }
}
