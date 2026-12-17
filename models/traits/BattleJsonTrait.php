<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\Battle;
use stdClass;
use yii\helpers\Json;
use yii\helpers\Url;

use function array_map;
use function count;
use function in_array;
use function is_string;
use function json_decode;
use function usort;

/**
 * Represents Battle in the API responses and the API document
 */
#[InjectTo([Battle::class])]
trait BattleJsonTrait
{
    /**
     * @param string[] $skips
     * @return array<string, mixed>
     */
    public function toJsonArray(array $skips = []): array
    {
        // A JSON string in the jsonb column, or the decoded array
        $uaVariables = $this->getAttribute('ua_variables');
        $events = null;
        if (!TypeHelper::isBlank($this->events) && !in_array('events', $skips, true)) {
            $events = TypeHelper::arrayOf(Json::decode($this->events, false), stdClass::class);
            usort($events, static fn (stdClass $a, stdClass $b): int => $a->at <=> $b->at);
        }
        return [
            'id' => $this->id,
            'url' => Url::to(['show/battle', 'screen_name' => $this->user->screen_name, 'battle' => $this->id], true),
            'user' => !in_array('user', $skips, true) ? $this->user->toJsonArray() : null,
            'lobby' => $this->lobby !== null ? $this->lobby->toJsonArray() : null,
            'rule' => $this->rule !== null ? $this->rule->toJsonArray() : null,
            'map' => $this->map !== null ? $this->map->toJsonArray() : null,
            'weapon' => $this->weapon !== null ? $this->weapon->toJsonArray() : null,
            'rank' => $this->rank !== null ? $this->rank->toJsonArray() : null,
            'rank_exp' => $this->rank_exp,
            'rank_after' => $this->rankAfter !== null ? $this->rankAfter->toJsonArray() : null,
            'rank_exp_after' => $this->rank_exp_after,
            'level' => $this->level,
            'level_after' => $this->level_after,
            'cash' => $this->cash,
            'cash_after' => $this->cash_after,
            'result' => $this->is_win === true ? 'win' : ($this->is_win === false ? 'lose' : null),
            'rank_in_team' => $this->rank_in_team,
            'kill' => $this->kill,
            'death' => $this->death,
            'kill_ratio' => isset($this->kill_ratio) ? (float)$this->kill_ratio : null,
            'max_kill_combo' => $this->max_kill_combo,
            'max_kill_streak' => $this->max_kill_streak,
            'death_reasons' => in_array('death_reasons', $skips, true)
                ? null
                : array_map(
                    static fn ($model): array => $model->toJsonArray(),
                    $this->battleDeathReasons,
                ),
            'gender' => $this->gender !== null ? $this->gender->toJsonArray() : null,
            'fest_title' => $this->festTitle !== null
                ? $this->festTitle->toJsonArray($this->gender)
                : null,
            'fest_exp' => $this->fest_exp,
            'fest_title_after' => $this->festTitleAfter !== null
                ? $this->festTitleAfter->toJsonArray($this->gender)
                : null,
            'fest_exp_after' => $this->fest_exp_after,
            'fest_power' => $this->fest_power,
            'my_team_power' => $this->my_team_power,
            'his_team_power' => $this->his_team_power,
            'my_point' => $this->my_point,
            'my_team_final_point' => $this->my_team_final_point,
            'his_team_final_point' => $this->his_team_final_point,
            'my_team_final_percent' => $this->my_team_final_percent,
            'his_team_final_percent' => $this->his_team_final_percent,
            'knock_out' => $this->is_knock_out,
            'my_team_count' => $this->my_team_count,
            'his_team_count' => $this->his_team_count,
            'my_team_color' => [
                'hue' => $this->my_team_color_hue,
                'rgb' => $this->my_team_color_rgb,
            ],
            'his_team_color' => [
                'hue' => $this->his_team_color_hue,
                'rgb' => $this->his_team_color_rgb,
            ],
            'image_judge' => $this->battleImageJudge !== null
                ? Url::to(Yii::getAlias('@web/images') . '/' . $this->battleImageJudge->filename, true)
                : null,
            'image_result' => $this->battleImageResult !== null
                ? Url::to(Yii::getAlias('@web/images') . '/' . $this->battleImageResult->filename, true)
                : null,
            'image_gear' => $this->battleImageGear !== null
                ? Url::to(Yii::getAlias('@web/images') . '/' . $this->battleImageGear->filename, true)
                : null,
            'gears' => in_array('gears', $skips, true)
                ? null
                : [
                    'headgear' => $this->headgear !== null ? $this->headgear->toJsonArray() : null,
                    'clothing' => $this->clothing !== null ? $this->clothing->toJsonArray() : null,
                    'shoes' => $this->shoes !== null ? $this->shoes->toJsonArray() : null,
                ],
            'period' => $this->period,
            'players' => in_array('players', $skips, true) || count($this->sortedBattlePlayers) === 0
                ? null
                : array_map(
                    static fn ($model): array => $model->toJsonArray(),
                    $this->sortedBattlePlayers,
                ),
            'events' => $events,
            'agent' => [
                'name' => $this->agent !== null ? $this->agent->name : null,
                'version' => $this->agent !== null ? $this->agent->version : null,
                'game_version' => $this->agentGameVersion->name ?? null,
                'game_version_date' => $this->agent_game_version_date,
                'custom' => $this->ua_custom,
                'variables' => !TypeHelper::isBlankOrEmptyArray($uaVariables)
                    ? (is_string($uaVariables)
                        ? json_decode($uaVariables, false)
                        : $uaVariables
                    )
                    : null,
            ],
            'automated' => !!$this->is_automated,
            'environment' => $this->env !== null ? $this->env->text : null,
            'link_url' => (string)$this->link_url !== '' ? $this->link_url : null,
            'note' => (string)$this->note !== '' ? $this->note : null,
            'game_version' => $this->splatoonVersion !== null ? $this->splatoonVersion->name : null,
            'nawabari_bonus' => ($this->rule->key ?? null) === 'nawabari' && $this->bonus !== null
                ? (int)$this->bonus->bonus
                : null,
            'start_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->start_at)),
            'end_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->end_at)),
            'register_at' => DateTimeFormatter::dateTimeToJsonTime(new DateTimeImmutable($this->at)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toIkaLogJson(): array
    {
        $ret = [
            'time' => new DateTimeImmutable($this->end_at ?? $this->at)->getTimestamp(),
            'event' => 'GameResult',
            'map' => $this->map !== null ? Yii::t('app-map', $this->map->name) : '?',
            'rule' => $this->rule !== null ? Yii::t('app-rule', $this->rule->name) : '?',
            'result' => $this->is_win === null
                ? 'unknown'
                : ($this->is_win ? 'win' : 'lose'),
        ];
        if ($this->rank !== null) {
            $ret['udemae_pre'] = Yii::t('app-rank', $this->rank->name);
            if ($this->rank_exp !== null) {
                $ret['udemae_exp_pre'] = (int)$this->rank_exp;
            }
        }
        if ($this->rankAfter !== null) {
            $ret['udemae_after'] = Yii::t('app-rank', $this->rankAfter->name);
            if ($this->rank_exp_after !== null) {
                $ret['udemae_exp_after'] = (int)$this->rank_exp_after;
            }
        }
        if ($this->cash_after !== null) {
            $ret['cash_after'] = (int)$this->cash_after;
        }
        if ($this->is_win !== null) {
            $ret['team'] = $this->is_win ? 1 : 2;
        }
        if ($this->kill !== null) {
            $ret['kills'] = (int)$this->kill;
        }
        if ($this->death !== null) {
            $ret['deaths'] = (int)$this->death;
        }
        if ($this->my_point !== null) {
            $ret['score'] = (int)$this->my_point;
        }
        if ($this->weapon !== null) {
            $ret['weapon'] = Yii::t('app-weapon', $this->weapon->name);
        }
        if ($this->rank_in_team !== null) {
            $ret['rank_in_team'] = (int)$this->rank_in_team;
        }

        if ($this->sortedBattlePlayers !== []) {
            $ret['players'] = array_map(
                function ($p): array|stdClass {
                    $ret = [];
                    if ($this->is_win !== null) {
                        $ret['team'] = $this->is_win === $p->is_my_team ? 1 : 2;
                    }
                    if ($p->kill !== null) {
                        $ret['kills'] = (int)$p->kill;
                    }
                    if ($p->death !== null) {
                        $ret['deaths'] = (int)$p->death;
                    }
                    if ($p->point !== null) {
                        $ret['score'] = (int)$p->point;
                    }
                    if ($p->rank !== null) {
                        $ret['udemae_pre'] = Yii::t('app-rank', $p->rank->name);
                    }
                    if ($p->weapon !== null) {
                        $ret['weapon'] = Yii::t('app-weapon', $p->weapon->name);
                    }
                    if ($p->rank_in_team !== null) {
                        $ret['rank_in_team'] = (int)$p->rank_in_team;
                    }
                    if ($ret === []) {
                        return new stdClass();
                    }
                    return $ret;
                },
                $this->sortedBattlePlayers,
            );
        }
        return $ret;
    }
}
