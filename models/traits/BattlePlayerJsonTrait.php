<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\BattlePlayer;

/**
 * Represents BattlePlayer in the API responses and the API document
 */
#[InjectTo([BattlePlayer::class])]
trait BattlePlayerJsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'team' => $this->is_my_team ? 'my' : 'his',
            'is_me' => !!$this->is_me,
            'weapon' => $this->weapon !== null ? $this->weapon->toJsonArray() : null,
            'rank' => $this->rank !== null ? $this->rank->toJsonArray() : null,
            'level' => (string)$this->level === '' ? null : (int)$this->level,
            'rank_in_team' => (string)$this->rank_in_team === '' ? null : (int)$this->rank_in_team,
            'kill' => (string)$this->kill === '' ? null : (int)$this->kill,
            'death' => (string)$this->death === '' ? null : (int)$this->death,
            'my_kill' => (string)$this->my_kill === '' ? null : (int)$this->my_kill,
            'point' => (string)$this->point === '' ? null : (int)$this->point,
        ];
    }
}
