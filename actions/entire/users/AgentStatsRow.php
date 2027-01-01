<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\users;

/**
 * The battles and users of a user agent of Splatoon in the last 24 hours
 *
 * The property names are those the view reads as the attributes of the grid.
 */
final readonly class AgentStatsRow
{
    /**
     * @param string $agent_prod_url The URL of the product, or an empty string
     * @param string $agent_rev_url The URL of the version, or an empty string
     */
    public function __construct(
        public int $agent_id,
        public int $battle,
        public int $user,
        public string $agent_name,
        public string $agent_version,
        public bool $agent_is_old,
        public string $agent_prod_url,
        public string $agent_rev_url,
    ) {
    }
}
