<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\UserStat;

/**
 * Represents UserStat in the API responses and the API document
 */
#[InjectTo([UserStat::class])]
trait UserStatJsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'entire' => [
                'battle_count' => $this->battle_count,
                'wp' => $this->wp === null ? null : (float)$this->wp,
                'wp_24h' => $this->wp_short === null ? null : (float)$this->wp_short,
                'kill' => $this->total_kill,
                'death' => $this->total_death,
                'kd_available_battle' => $this->total_kd_battle_count,
            ],
            'nawabari' => [
                'battle_count' => $this->nawabari_count,
                'wp' => $this->nawabari_wp === null ? null : (float)$this->nawabari_wp,
                'kill' => $this->nawabari_kill,
                'death' => $this->nawabari_death,
            ],
            'gachi' => [
                'battle_count' => $this->gachi_count,
                'wp' => $this->gachi_wp === null ? null : (float)$this->gachi_wp,
                'kill' => $this->gachi_kill,
                'death' => $this->gachi_death,
            ],
        ];
    }
}
