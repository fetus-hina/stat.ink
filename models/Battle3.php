<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "battle3".
 *
 * @property integer $id
 * @property string $uuid
 * @property string $client_uuid
 * @property integer $user_id
 * @property integer|null $lobby_id
 * @property integer|null $rule_id
 * @property integer|null $map_id
 * @property integer|null $weapon_id
 * @property integer|null $result_id
 * @property boolean|null $is_knockout
 * @property integer|null $rank_in_team
 * @property integer|null $kill
 * @property integer|null $assist
 * @property integer|null $kill_or_assist
 * @property integer|null $death
 * @property integer|null $special
 * @property integer|null $inked
 * @property integer|null $our_team_inked
 * @property integer|null $their_team_inked
 * @property-read numeric-string|null $our_team_percent
 * @property-write float|string|null $our_team_percent
 * @property-read numeric-string|null $their_team_percent
 * @property-write float|string|null $their_team_percent
 * @property integer|null $our_team_count
 * @property integer|null $their_team_count
 * @property integer|null $level_before
 * @property integer|null $level_after
 * @property integer|null $rank_before_id
 * @property integer|null $rank_before_s_plus
 * @property integer|null $rank_before_exp
 * @property integer|null $rank_after_id
 * @property integer|null $rank_after_s_plus
 * @property integer|null $rank_after_exp
 * @property integer|null $cash_before
 * @property integer|null $cash_after
 * @property string|null $note
 * @property string|null $private_note
 * @property string|null $link_url
 * @property integer|null $version_id
 * @property integer|null $agent_id
 * @property boolean $is_automated
 * @property boolean $use_for_entire
 * @property-read string|null $start_at
 * @property-write string|ExpressionInterface|null $start_at
 * @property-read string|null $end_at
 * @property-write string|ExpressionInterface|null $end_at
 * @property integer|null $period
 * @property string $remote_addr
 * @property integer $remote_port
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property boolean $is_deleted
 * @property integer|null $challenge_win
 * @property integer|null $challenge_lose
 * @property integer|null $rank_exp_change
 * @property boolean|null $is_rank_up_battle
 * @property integer|null $clout_before
 * @property integer|null $clout_after
 * @property integer|null $clout_change
 * @property integer|null $fest_dragon_id
 * @property-read numeric-string|null $fest_power
 * @property-write float|string|null $fest_power
 * @property boolean $has_disconnect
 * @property-read numeric-string|null $x_power_before
 * @property-write float|string|null $x_power_before
 * @property-read numeric-string|null $x_power_after
 * @property-write float|string|null $x_power_after
 * @property integer|null $our_team_role_id
 * @property integer|null $their_team_role_id
 * @property integer|null $third_team_role_id
 * @property string|null $our_team_color
 * @property string|null $their_team_color
 * @property string|null $third_team_color
 * @property integer|null $our_team_theme_id
 * @property integer|null $their_team_theme_id
 * @property integer|null $third_team_theme_id
 * @property integer|null $third_team_inked
 * @property-read numeric-string|null $third_team_percent
 * @property-write float|string|null $third_team_percent
 * @property integer|null $signal
 * @property string|null $replay_code
 * @property-read numeric-string|null $bankara_power_before
 * @property-write float|string|null $bankara_power_before
 * @property-read numeric-string|null $bankara_power_after
 * @property-write float|string|null $bankara_power_after
 * @property integer|null $event_id
 * @property-read numeric-string|null $event_power
 * @property-write float|string|null $event_power
 * @property integer|null $conch_clash_id
 * @property-read numeric-string|null $series_weapon_power_before
 * @property-write float|string|null $series_weapon_power_before
 * @property-read numeric-string|null $series_weapon_power_after
 * @property-write float|string|null $series_weapon_power_after
 *
 * @property Agent|null $agent
 * @property BattleAgentVariable3[] $battleAgentVariable3s
 * @property BattleImageGear3|null $battleImageGear3
 * @property BattleImageJudge3|null $battleImageJudge3
 * @property BattleImageResult3|null $battleImageResult3
 * @property BattleMedal3[] $battleMedal3s
 * @property BattlePlayer3[] $battlePlayer3s
 * @property BattleTricolorPlayer3[] $battleTricolorPlayer3s
 * @property ConchClash3|null $conchClash
 * @property Event3|null $event
 * @property DragonMatch3|null $festDragon
 * @property Lobby3|null $lobby
 * @property Map3|null $map
 * @property Medal3[] $medals
 * @property TricolorRole3|null $ourTeamRole
 * @property Splatfest3Theme|null $ourTeamTheme
 * @property Rank3|null $rankAfter
 * @property Rank3|null $rankBefore
 * @property Result3|null $result
 * @property Rule3|null $rule
 * @property TricolorRole3|null $theirTeamRole
 * @property Splatfest3Theme|null $theirTeamTheme
 * @property TricolorRole3|null $thirdTeamRole
 * @property Splatfest3Theme|null $thirdTeamTheme
 * @property User $user
 * @property UserExportJson3[] $userExportJson3s
 * @property AgentVariable3[] $variables
 * @property SplatoonVersion3|null $version
 * @property Weapon3|null $weapon
 */
class Battle3 extends ActiveRecord
{
    #[Override]
    public static function tableName()
    {
        return 'battle3';
    }

    #[Override]
    public function rules()
    {
        return [
            [['lobby_id', 'rule_id', 'map_id', 'weapon_id', 'result_id', 'is_knockout', 'rank_in_team', 'kill', 'assist', 'kill_or_assist', 'death', 'special', 'inked', 'our_team_inked', 'their_team_inked', 'our_team_percent', 'their_team_percent', 'our_team_count', 'their_team_count', 'level_before', 'level_after', 'rank_before_id', 'rank_before_s_plus', 'rank_before_exp', 'rank_after_id', 'rank_after_s_plus', 'rank_after_exp', 'cash_before', 'cash_after', 'note', 'private_note', 'link_url', 'version_id', 'agent_id', 'start_at', 'end_at', 'period', 'challenge_win', 'challenge_lose', 'rank_exp_change', 'is_rank_up_battle', 'clout_before', 'clout_after', 'clout_change', 'fest_dragon_id', 'fest_power', 'x_power_before', 'x_power_after', 'our_team_role_id', 'their_team_role_id', 'third_team_role_id', 'our_team_color', 'their_team_color', 'third_team_color', 'our_team_theme_id', 'their_team_theme_id', 'third_team_theme_id', 'third_team_inked', 'third_team_percent', 'signal', 'replay_code', 'bankara_power_before', 'bankara_power_after', 'event_id', 'event_power', 'conch_clash_id', 'series_weapon_power_before', 'series_weapon_power_after'], 'default', 'value' => null],
            [['has_disconnect'], 'default', 'value' => 0],
            [['uuid', 'client_uuid', 'user_id', 'remote_addr', 'remote_port', 'created_at', 'updated_at'], 'required'],
            [['uuid', 'client_uuid', 'note', 'private_note', 'link_url', 'remote_addr'], 'string'],
            [['user_id', 'lobby_id', 'rule_id', 'map_id', 'weapon_id', 'result_id', 'rank_in_team', 'kill', 'assist', 'kill_or_assist', 'death', 'special', 'inked', 'our_team_inked', 'their_team_inked', 'our_team_count', 'their_team_count', 'level_before', 'level_after', 'rank_before_id', 'rank_before_s_plus', 'rank_before_exp', 'rank_after_id', 'rank_after_s_plus', 'rank_after_exp', 'cash_before', 'cash_after', 'version_id', 'agent_id', 'period', 'remote_port', 'challenge_win', 'challenge_lose', 'rank_exp_change', 'clout_before', 'clout_after', 'clout_change', 'fest_dragon_id', 'our_team_role_id', 'their_team_role_id', 'third_team_role_id', 'our_team_theme_id', 'their_team_theme_id', 'third_team_theme_id', 'third_team_inked', 'signal', 'event_id', 'conch_clash_id'], 'default', 'value' => null],
            [['user_id', 'lobby_id', 'rule_id', 'map_id', 'weapon_id', 'result_id', 'rank_in_team', 'kill', 'assist', 'kill_or_assist', 'death', 'special', 'inked', 'our_team_inked', 'their_team_inked', 'our_team_count', 'their_team_count', 'level_before', 'level_after', 'rank_before_id', 'rank_before_s_plus', 'rank_before_exp', 'rank_after_id', 'rank_after_s_plus', 'rank_after_exp', 'cash_before', 'cash_after', 'version_id', 'agent_id', 'period', 'remote_port', 'challenge_win', 'challenge_lose', 'rank_exp_change', 'clout_before', 'clout_after', 'clout_change', 'fest_dragon_id', 'our_team_role_id', 'their_team_role_id', 'third_team_role_id', 'our_team_theme_id', 'their_team_theme_id', 'third_team_theme_id', 'third_team_inked', 'signal', 'event_id', 'conch_clash_id'], 'integer'],
            [['is_knockout', 'is_automated', 'use_for_entire', 'is_deleted', 'is_rank_up_battle', 'has_disconnect'], 'boolean'],
            [['our_team_percent', 'their_team_percent', 'fest_power', 'x_power_before', 'x_power_after', 'third_team_percent', 'bankara_power_before', 'bankara_power_after', 'event_power', 'series_weapon_power_before', 'series_weapon_power_after'], 'number'],
            [['start_at', 'end_at', 'created_at', 'updated_at'], 'safe'],
            [['our_team_color', 'their_team_color', 'third_team_color'], 'string', 'max' => 8],
            [['replay_code'], 'string', 'max' => 16],
            [['uuid'], 'unique'],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => Agent::class, 'targetAttribute' => ['agent_id' => 'id']],
            [['conch_clash_id'], 'exist', 'skipOnError' => true, 'targetClass' => ConchClash3::class, 'targetAttribute' => ['conch_clash_id' => 'id']],
            [['fest_dragon_id'], 'exist', 'skipOnError' => true, 'targetClass' => DragonMatch3::class, 'targetAttribute' => ['fest_dragon_id' => 'id']],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => Event3::class, 'targetAttribute' => ['event_id' => 'id']],
            [['lobby_id'], 'exist', 'skipOnError' => true, 'targetClass' => Lobby3::class, 'targetAttribute' => ['lobby_id' => 'id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map3::class, 'targetAttribute' => ['map_id' => 'id']],
            [['rank_before_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank3::class, 'targetAttribute' => ['rank_before_id' => 'id']],
            [['rank_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank3::class, 'targetAttribute' => ['rank_after_id' => 'id']],
            [['result_id'], 'exist', 'skipOnError' => true, 'targetClass' => Result3::class, 'targetAttribute' => ['result_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['our_team_theme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest3Theme::class, 'targetAttribute' => ['our_team_theme_id' => 'id']],
            [['their_team_theme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest3Theme::class, 'targetAttribute' => ['their_team_theme_id' => 'id']],
            [['third_team_theme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest3Theme::class, 'targetAttribute' => ['third_team_theme_id' => 'id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion3::class, 'targetAttribute' => ['version_id' => 'id']],
            [['our_team_role_id'], 'exist', 'skipOnError' => true, 'targetClass' => TricolorRole3::class, 'targetAttribute' => ['our_team_role_id' => 'id']],
            [['their_team_role_id'], 'exist', 'skipOnError' => true, 'targetClass' => TricolorRole3::class, 'targetAttribute' => ['their_team_role_id' => 'id']],
            [['third_team_role_id'], 'exist', 'skipOnError' => true, 'targetClass' => TricolorRole3::class, 'targetAttribute' => ['third_team_role_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'uuid' => 'Uuid',
            'client_uuid' => 'Client Uuid',
            'user_id' => 'User ID',
            'lobby_id' => 'Lobby ID',
            'rule_id' => 'Rule ID',
            'map_id' => 'Map ID',
            'weapon_id' => 'Weapon ID',
            'result_id' => 'Result ID',
            'is_knockout' => 'Is Knockout',
            'rank_in_team' => 'Rank In Team',
            'kill' => 'Kill',
            'assist' => 'Assist',
            'kill_or_assist' => 'Kill Or Assist',
            'death' => 'Death',
            'special' => 'Special',
            'inked' => 'Inked',
            'our_team_inked' => 'Our Team Inked',
            'their_team_inked' => 'Their Team Inked',
            'our_team_percent' => 'Our Team Percent',
            'their_team_percent' => 'Their Team Percent',
            'our_team_count' => 'Our Team Count',
            'their_team_count' => 'Their Team Count',
            'level_before' => 'Level Before',
            'level_after' => 'Level After',
            'rank_before_id' => 'Rank Before ID',
            'rank_before_s_plus' => 'Rank Before S Plus',
            'rank_before_exp' => 'Rank Before Exp',
            'rank_after_id' => 'Rank After ID',
            'rank_after_s_plus' => 'Rank After S Plus',
            'rank_after_exp' => 'Rank After Exp',
            'cash_before' => 'Cash Before',
            'cash_after' => 'Cash After',
            'note' => 'Note',
            'private_note' => 'Private Note',
            'link_url' => 'Link Url',
            'version_id' => 'Version ID',
            'agent_id' => 'Agent ID',
            'is_automated' => 'Is Automated',
            'use_for_entire' => 'Use For Entire',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'period' => 'Period',
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'is_deleted' => 'Is Deleted',
            'challenge_win' => 'Challenge Win',
            'challenge_lose' => 'Challenge Lose',
            'rank_exp_change' => 'Rank Exp Change',
            'is_rank_up_battle' => 'Is Rank Up Battle',
            'clout_before' => 'Clout Before',
            'clout_after' => 'Clout After',
            'clout_change' => 'Clout Change',
            'fest_dragon_id' => 'Fest Dragon ID',
            'fest_power' => 'Fest Power',
            'has_disconnect' => 'Has Disconnect',
            'x_power_before' => 'X Power Before',
            'x_power_after' => 'X Power After',
            'our_team_role_id' => 'Our Team Role ID',
            'their_team_role_id' => 'Their Team Role ID',
            'third_team_role_id' => 'Third Team Role ID',
            'our_team_color' => 'Our Team Color',
            'their_team_color' => 'Their Team Color',
            'third_team_color' => 'Third Team Color',
            'our_team_theme_id' => 'Our Team Theme ID',
            'their_team_theme_id' => 'Their Team Theme ID',
            'third_team_theme_id' => 'Third Team Theme ID',
            'third_team_inked' => 'Third Team Inked',
            'third_team_percent' => 'Third Team Percent',
            'signal' => 'Signal',
            'replay_code' => 'Replay Code',
            'bankara_power_before' => 'Bankara Power Before',
            'bankara_power_after' => 'Bankara Power After',
            'event_id' => 'Event ID',
            'event_power' => 'Event Power',
            'conch_clash_id' => 'Conch Clash ID',
            'series_weapon_power_before' => 'Series Weapon Power Before',
            'series_weapon_power_after' => 'Series Weapon Power After',
        ];
    }

    public function getAgent(): ActiveQuery
    {
        return $this->hasOne(Agent::class, ['id' => 'agent_id']);
    }

    public function getBattleAgentVariable3s(): ActiveQuery
    {
        return $this->hasMany(BattleAgentVariable3::class, ['battle_id' => 'id']);
    }

    public function getBattleImageGear3(): ActiveQuery
    {
        return $this->hasOne(BattleImageGear3::class, ['battle_id' => 'id']);
    }

    public function getBattleImageJudge3(): ActiveQuery
    {
        return $this->hasOne(BattleImageJudge3::class, ['battle_id' => 'id']);
    }

    public function getBattleImageResult3(): ActiveQuery
    {
        return $this->hasOne(BattleImageResult3::class, ['battle_id' => 'id']);
    }

    public function getBattleMedal3s(): ActiveQuery
    {
        return $this->hasMany(BattleMedal3::class, ['battle_id' => 'id']);
    }

    public function getBattlePlayer3s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer3::class, ['battle_id' => 'id']);
    }

    public function getBattleTricolorPlayer3s(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayer3::class, ['battle_id' => 'id']);
    }

    public function getConchClash(): ActiveQuery
    {
        return $this->hasOne(ConchClash3::class, ['id' => 'conch_clash_id']);
    }

    public function getEvent(): ActiveQuery
    {
        return $this->hasOne(Event3::class, ['id' => 'event_id']);
    }

    public function getFestDragon(): ActiveQuery
    {
        return $this->hasOne(DragonMatch3::class, ['id' => 'fest_dragon_id']);
    }

    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby3::class, ['id' => 'lobby_id']);
    }

    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map3::class, ['id' => 'map_id']);
    }

    public function getMedals(): ActiveQuery
    {
        return $this->hasMany(Medal3::class, ['id' => 'medal_id'])->viaTable('battle_medal3', ['battle_id' => 'id']);
    }

    public function getOurTeamRole(): ActiveQuery
    {
        return $this->hasOne(TricolorRole3::class, ['id' => 'our_team_role_id']);
    }

    public function getOurTeamTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest3Theme::class, ['id' => 'our_team_theme_id']);
    }

    public function getRankAfter(): ActiveQuery
    {
        return $this->hasOne(Rank3::class, ['id' => 'rank_after_id']);
    }

    public function getRankBefore(): ActiveQuery
    {
        return $this->hasOne(Rank3::class, ['id' => 'rank_before_id']);
    }

    public function getResult(): ActiveQuery
    {
        return $this->hasOne(Result3::class, ['id' => 'result_id']);
    }

    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    public function getTheirTeamRole(): ActiveQuery
    {
        return $this->hasOne(TricolorRole3::class, ['id' => 'their_team_role_id']);
    }

    public function getTheirTeamTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest3Theme::class, ['id' => 'their_team_theme_id']);
    }

    public function getThirdTeamRole(): ActiveQuery
    {
        return $this->hasOne(TricolorRole3::class, ['id' => 'third_team_role_id']);
    }

    public function getThirdTeamTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest3Theme::class, ['id' => 'third_team_theme_id']);
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getUserExportJson3s(): ActiveQuery
    {
        return $this->hasMany(UserExportJson3::class, ['last_battle_id' => 'id']);
    }

    public function getVariables(): ActiveQuery
    {
        return $this->hasMany(AgentVariable3::class, ['id' => 'variable_id'])->viaTable('battle_agent_variable3', ['battle_id' => 'id']);
    }

    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion3::class, ['id' => 'version_id']);
    }

    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon3::class, ['id' => 'weapon_id']);
    }
}
