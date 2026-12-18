<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use Yii;
use app\attributes\InjectTo;
use app\components\formatters\api\DecimalApiFormatter;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\Battle2;
use app\models\Battle2Splatnet;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\helpers\Url;

use function array_map;
use function count;
use function floatval;
use function in_array;
use function is_array;
use function is_object;
use function is_string;
use function sprintf;
use function usort;

/**
 * Represents Battle2 in the API responses and the API document
 *
 * @property-read Battle2Splatnet|null $splatnetJson
 */
#[InjectTo([Battle2::class])]
trait Battle2JsonTrait
{
    /**
     * @return ActiveQuery<Battle2Splatnet>
     */
    public function getSplatnetJson(): ActiveQuery
    {
        return $this->hasOne(Battle2Splatnet::class, ['id' => 'id']);
    }

    /**
     * @param string[] $skips
     * @return array<string, mixed>
     */
    public function toJsonArray(array $skips = []): array
    {
        $events = null;
        if ($this->events !== null && !in_array('events', $skips, true)) {
            $tmp = $this->events->events ?? null;
            if (!TypeHelper::isBlank($tmp)) {
                $events = Json::decode($tmp);
            }

            if (is_array($events)) {
                usort(
                    $events,
                    static fn (mixed $a, mixed $b): int => (TypeHelper::array($a)['at'] ?? null)
                        <=> (TypeHelper::array($b)['at'] ?? null),
                );
            } else {
                $events = null;
            }
        }

        // A JSON string in the jsonb column, or the decoded array
        $variables = $this->getAttribute('ua_variables');

        $splatnetJson = null;
        if ($this->splatnetJson !== null && !in_array('splatnet_json', $skips, true)) {
            // The decoded array, or the object that the validation made
            $tmp = $this->splatnetJson->getAttribute('json');
            if (is_object($tmp)) {
                $splatnetJson = $tmp;
            } elseif (is_array($tmp) && ArrayHelper::isAssociative($tmp)) {
                $splatnetJson = (object)$tmp;
            }
            unset($tmp);
        }

        return [
            'id' => $this->id,
            // 'uuid' => $this->client_uuid,
            'splatnet_number' => $this->splatnet_number,
            'url' => Url::to([
                'show-v2/battle',
                'screen_name' => $this->user->screen_name,
                'battle' => $this->id,
            ], true),
            'user' => !in_array('user', $skips, true)
                ? $this->user->toJsonArray()
                : null,
            'lobby' => $this->lobby !== null ? $this->lobby->toJsonArray() : null,
            'mode' => $this->mode !== null ? $this->mode->toJsonArray(false) : null,
            'rule' => $this->rule !== null ? $this->rule->toJsonArray() : null,
            'map' => $this->map !== null ? $this->map->toJsonArray() : null,
            'weapon' => $this->weapon !== null ? $this->weapon->toJsonArray() : null,
            'freshness' => $this->freshness !== null
                ? [
                    'freshness' => floatval($this->freshness),
                    'title' => $this->freshnessModel !== null
                        ? $this->freshnessModel->toJsonArray()
                        : null,
                ]
                : null,
            'rank' => $this->rank !== null ? $this->rank->toJsonArray() : null,
            'rank_exp' => $this->rank_exp,
            'rank_after' => $this->rankAfter !== null ? $this->rankAfter->toJsonArray() : null,
            'rank_exp_after' => $this->rank_after_exp,
            'x_power' => DecimalApiFormatter::toJson($this->x_power),
            'x_power_after' => DecimalApiFormatter::toJson($this->x_power_after),
            'estimate_x_power' => $this->estimate_x_power,
            'level' => $this->level,
            'level_after' => $this->level_after,
            'star_rank' => $this->star_rank,
            //'cash' => $this->cash,
            //'cash_after' => $this->cash_after,
            'result' => $this->is_win === true ? 'win' : ($this->is_win === false ? 'lose' : null),
            'knock_out' => $this->is_knockout,
            'rank_in_team' => $this->rank_in_team,
            'kill' => $this->kill,
            'death' => $this->death,
            'kill_or_assist' => $this->kill_or_assist,
            'special' => $this->special,
            'kill_ratio' => isset($this->kill_ratio) ? floatval($this->kill_ratio) : null,
            'kill_rate' => isset($this->kill_rate) ? floatval($this->kill_rate) / 100 : null,
            'max_kill_combo' => $this->max_kill_combo,
            'max_kill_streak' => $this->max_kill_streak,
            'death_reasons' => in_array('death_reasons', $skips, true)
                ? null
                : array_map(
                    static fn ($model): array => $model->toJsonArray(),
                    $this->battleDeathReasons,
                ),
            'my_point' => $this->my_point,
            'estimate_gachi_power' => $this->estimate_gachi_power,
            'league_point' => DecimalApiFormatter::toJson($this->league_point),
            'my_team_estimate_league_point' => $this->my_team_estimate_league_point,
            'his_team_estimate_league_point' => $this->his_team_estimate_league_point,
            'my_team_point' => $this->my_team_point,
            'his_team_point' => $this->his_team_point,
            'my_team_percent' => DecimalApiFormatter::toJson($this->my_team_percent),
            'his_team_percent' => DecimalApiFormatter::toJson($this->his_team_percent),
            'my_team_count' => $this->my_team_count,
            'his_team_count' => $this->his_team_count,
            // 'my_team_color' => [
            //     'hue' => $this->my_team_color_hue,
            //     'rgb' => $this->my_team_color_rgb,
            // ],
            // 'his_team_color' => [
            //     'hue' => $this->his_team_color_hue,
            //     'rgb' => $this->his_team_color_rgb,
            // ],
            'my_team_id' => $this->my_team_id,
            'his_team_id' => $this->his_team_id,
            'species' => $this->species !== null ? $this->species->toJsonArray() : null,
            'gender' => $this->gender !== null ? $this->gender->toJsonArray() : null,
            'fest_title' => $this->festTitle !== null
                ? $this->festTitle->toJsonArray(
                    $this->gender,
                    $this->my_team_fest_theme_id !== null ? $this->myTeamFestTheme?->name : null,
                )
                : null,
            'fest_exp' => $this->fest_exp,
            'fest_title_after' => $this->festTitleAfter !== null
                ? $this->festTitleAfter->toJsonArray(
                    $this->gender,
                    $this->my_team_fest_theme_id !== null ? $this->myTeamFestTheme?->name : null,
                )
                : null,
            'fest_exp_after' => $this->fest_exp_after,
            'fest_power' => DecimalApiFormatter::toJson($this->fest_power),
            'my_team_estimate_fest_power' => $this->my_team_estimate_fest_power,
            'his_team_my_team_estimate_fest_power' => $this->his_team_estimate_fest_power,
            'my_team_fest_theme' => $this->my_team_fest_theme_id !== null
                ? $this->myTeamFestTheme?->name
                : null,
            'his_team_fest_theme' => $this->his_team_fest_theme_id !== null
                ? $this->hisTeamFestTheme?->name
                : null,
            'my_team_nickname' => $this->my_team_nickname_id !== null
                ? $this->myTeamNickname?->name
                : null,
            'his_team_nickname' => $this->his_team_nickname_id !== null
                ? $this->hisTeamNickname?->name
                : null,
            'clout' => $this->clout,
            'total_clout' => $this->total_clout,
            'total_clout_after' => $this->total_clout_after,
            'my_team_win_streak' => $this->my_team_win_streak,
            'his_team_win_streak' => $this->his_team_win_streak,
            'synergy_bonus' => DecimalApiFormatter::toJson($this->synergy_bonus),
            'special_battle' => $this->special_battle_id !== null
                ? $this->specialBattle?->toJsonArray()
                : null,
            'image_judge' => $this->battleImageJudge !== null
                ? Url::to(
                    Yii::getAlias('@imageurl') . '/' . $this->battleImageJudge->filename,
                    true,
                )
                : null,
            'image_result' => $this->battleImageResult !== null
                ? Url::to(
                    Yii::getAlias('@imageurl') . '/' . $this->battleImageResult->filename,
                    true,
                )
                : null,
            'image_gear' => $this->battleImageGear !== null
                ? Url::to(
                    Yii::getAlias('@imageurl') . '/' . $this->battleImageGear->filename,
                    true,
                )
                : null,
            'gears' => in_array('gears', $skips, true)
                ? null
                : [
                    'headgear' => $this->headgear_id !== null ? $this->headgear?->toJsonArray() : null,
                    'clothing' => $this->clothing_id !== null ? $this->clothing?->toJsonArray() : null,
                    'shoes' => $this->shoes_id !== null ? $this->shoes?->toJsonArray() : null,
                ],
            'period' => $this->period,
            'period_range' => (function (): ?string {
                if ($this->period === null) {
                    return null;
                }
                [$from, $to] = BattleHelper::periodToRange2($this->period);
                return sprintf(
                    '%s/%s',
                    DateTimeFormatter::unixTimeToString($from),
                    DateTimeFormatter::unixTimeToString($to),
                );
            })(),
            'players' => in_array('players', $skips, true) || count($this->battlePlayers) === 0
                ? null
                : array_map(
                    fn ($model): array => $model->toJsonArray($this),
                    $this->battlePlayers,
                ),
            'events' => $events,
            'splatnet_json' => $splatnetJson,
            'agent' => [
                'name' => $this->agent !== null ? $this->agent->name : null,
                'version' => $this->agent !== null ? $this->agent->version : null,
                'game_version' => $this->agentGameVersion->name ?? null,
                'game_version_date' => $this->agent_game_version_date,
                'custom' => $this->ua_custom,
                'variables' => !TypeHelper::isBlankOrEmptyArray($variables)
                    ? (is_string($variables) ? Json::decode($variables, false) : $variables)
                    : null,
            ],
            'automated' => !!$this->is_automated,
            'environment' => $this->env !== null ? $this->env->text : null,
            'link_url' => (string)$this->link_url !== '' ? $this->link_url : null,
            'note' => (string)$this->note !== '' ? $this->note : null,
            'game_version' => $this->version !== null ? $this->version->name : null,
            'nawabari_bonus' => ($this->rule->key ?? null) === 'nawabari'
                ? 1000
                : null,
            'start_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->start_at)),
            'end_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->end_at)),
            'register_at' => DateTimeFormatter::dateTimeToJsonTime(new DateTimeImmutable($this->created_at)),
        ];
    }
}
