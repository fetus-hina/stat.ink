<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Battle2;
use app\models\BattlePlayer2;

/**
 * Represents BattlePlayer2 in the API responses and the API document
 */
#[InjectTo([BattlePlayer2::class])]
trait BattlePlayer2JsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(?Battle2 $battle = null): array
    {
        if ($battle === null && $this->fest_title_id !== null) {
            $battle = $this->battle;
        }
        return [
            'team' => $this->is_my_team ? 'my' : 'his',
            'is_me' => !!$this->is_me,
            'weapon' => $this->weapon_id !== null ? $this->weapon?->toJsonArray() : null,
            'level' => (string)$this->level === '' ? null : (int)$this->level,
            'rank' => $this->rank_id !== null ? $this->rank?->toJsonArray() : null,
            'star_rank' => (string)$this->star_rank === '' ? null : (int)$this->star_rank,
            'rank_in_team' => (string)$this->rank_in_team === '' ? null : (int)$this->rank_in_team,
            'kill' => (string)$this->kill === '' ? null : (int)$this->kill,
            'death' => (string)$this->death === '' ? null : (int)$this->death,
            'kill_or_assist' => (string)$this->kill_or_assist === '' ? null : (int)$this->kill_or_assist,
            'special' => (string)$this->special === '' ? null : (int)$this->special,
            'my_kill' => (string)$this->my_kill === '' ? null : (int)$this->my_kill,
            'point' => (string)$this->point === '' ? null : (int)$this->point,
            'name' => (string)$this->name === '' ? null : $this->name,
            'species' => $this->species_id !== null ? $this->species?->toJsonArray() : null,
            'gender' => $this->gender_id !== null ? $this->gender?->toJsonArray() : null,
            'fest_title' => $this->fest_title_id !== null
                ? $this->festTitle?->toJsonArray(
                    $this->gender,
                    $battle->my_team_fest_theme_id !== null && $battle->his_team_fest_theme_id !== null
                        ? ($this->is_my_team ? $battle->myTeamFestTheme?->name : $battle->hisTeamFestTheme?->name)
                        : null,
                )
                : null,
            'splatnet_id' => (string)$this->splatnet_id === '' ? null : $this->splatnet_id,
            'top_500' => $this->top_500,
            'icon' => $this->iconUrl,
        ];
    }
}
