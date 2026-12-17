<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\Battle2PeriodBehavior;
use app\components\behaviors\Battle2VersionBehavior;
use app\components\behaviors\ClientUuidBehavior;
use app\components\behaviors\KillRateBehavior;
use app\components\behaviors\KillRatioBehavior;
use app\components\behaviors\NowIfBlankBehavior;
use app\components\behaviors\RemoteAddrBehavior;
use app\components\behaviors\RemotePortBehavior;
use app\components\behaviors\TimestampBehavior;
use app\models\query\Battle2Query;
use app\models\traits\Battle2JsonTrait;
use app\models\traits\Battle2Trait;
use app\models\traits\RoughCountTrait;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "battle2".
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $lobby_id
 * @property int|null $mode_id
 * @property int|null $rule_id
 * @property int|null $map_id
 * @property int|null $weapon_id
 * @property bool|null $is_win
 * @property bool|null $is_knockout
 * @property int|null $level
 * @property int|null $level_after
 * @property int|null $rank_id
 * @property int|null $rank_exp
 * @property int|null $rank_after_id
 * @property int|null $rank_after_exp
 * @property int|null $rank_in_team
 * @property int|null $kill
 * @property int|null $death
 * @property-read numeric-string|null $kill_ratio
 * @property-write float|string|null $kill_ratio
 * @property-read numeric-string|null $kill_rate
 * @property-write float|string|null $kill_rate
 * @property int|null $max_kill_combo
 * @property int|null $max_kill_streak
 * @property int|null $my_point
 * @property int|null $my_team_point
 * @property int|null $his_team_point
 * @property-read numeric-string|null $my_team_percent
 * @property-write float|string|null $my_team_percent
 * @property-read numeric-string|null $his_team_percent
 * @property-write float|string|null $his_team_percent
 * @property int|null $my_team_count
 * @property int|null $his_team_count
 * @property int|null $my_team_color_hue
 * @property int|null $his_team_color_hue
 * @property string|null $my_team_color_rgb
 * @property string|null $his_team_color_rgb
 * @property int|null $cash
 * @property int|null $cash_after
 * @property string|null $note
 * @property string|null $private_note
 * @property string|null $link_url
 * @property int|null $period
 * @property int|null $version_id
 * @property int|null $bonus_id
 * @property int|null $env_id
 * @property string $client_uuid
 * @property array<mixed>|null $ua_variables
 * @property string|null $ua_custom
 * @property int|null $agent_game_version_id
 * @property string|null $agent_game_version_date
 * @property int|null $agent_id
 * @property bool $is_automated
 * @property bool $use_for_entire
 * @property string|null $remote_addr
 * @property int|null $remote_port
 * @property-read string|null $start_at
 * @property-write string|ExpressionInterface|null $start_at
 * @property-read string|null $end_at
 * @property-write string|ExpressionInterface|null $end_at
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property int|null $kill_or_assist
 * @property int|null $special
 * @property int|null $gender_id
 * @property int|null $fest_title_id
 * @property int|null $fest_exp
 * @property int|null $fest_title_after_id
 * @property int|null $fest_exp_after
 * @property int|null $splatnet_number
 * @property string|null $my_team_id
 * @property string|null $his_team_id
 * @property int|null $estimate_gachi_power
 * @property-read numeric-string|null $league_point
 * @property-write float|string|null $league_point
 * @property int|null $my_team_estimate_league_point
 * @property int|null $his_team_estimate_league_point
 * @property-read numeric-string|null $fest_power
 * @property-write float|string|null $fest_power
 * @property int|null $my_team_estimate_fest_power
 * @property int|null $his_team_estimate_fest_power
 * @property int|null $headgear_id
 * @property int|null $clothing_id
 * @property int|null $shoes_id
 * @property int|null $star_rank
 * @property int|null $my_team_fest_theme_id
 * @property int|null $his_team_fest_theme_id
 * @property-read numeric-string|null $x_power
 * @property-write float|string|null $x_power
 * @property-read numeric-string|null $x_power_after
 * @property-write float|string|null $x_power_after
 * @property int|null $estimate_x_power
 * @property int|null $species_id
 * @property int|null $special_battle_id
 * @property int|null $my_team_nickname_id
 * @property int|null $his_team_nickname_id
 * @property int|null $clout
 * @property int|null $total_clout
 * @property int|null $total_clout_after
 * @property-read numeric-string|null $synergy_bonus
 * @property-write float|string|null $synergy_bonus
 * @property int|null $my_team_win_streak
 * @property int|null $his_team_win_streak
 * @property-read numeric-string|null $freshness
 * @property-write float|string|null $freshness
 * @property bool $has_disconnect
 *
 * @property Agent|null $agent
 * @property SplatoonVersion2|null $agentGameVersion
 * @property Battle2Splatnet|null $battle2Splatnet
 * @property BattleDeathReason2[] $battleDeathReason2s
 * @property BattleEvents2|null $battleEvents2
 * @property BattleImage2[] $battleImage2s
 * @property BattlePlayer2[] $battlePlayer2s
 * @property TurfwarWinBonus2|null $bonus
 * @property GearConfiguration2|null $clothing
 * @property Environment|null $env
 * @property FestTitle|null $festTitle
 * @property FestTitle|null $festTitleAfter
 * @property Gender|null $gender
 * @property GearConfiguration2|null $headgear
 * @property Splatfest2Theme|null $hisTeamFestTheme
 * @property TeamNickname2|null $hisTeamNickname
 * @property Lobby2|null $lobby
 * @property Map2|null $map
 * @property Mode2|null $mode
 * @property Splatfest2Theme|null $myTeamFestTheme
 * @property TeamNickname2|null $myTeamNickname
 * @property Rank2|null $rank
 * @property Rank2|null $rankAfter
 * @property DeathReason2[] $reasons
 * @property Rule2|null $rule
 * @property GearConfiguration2|null $shoes
 * @property SpecialBattle2|null $specialBattle
 * @property Species2|null $species
 * @property BattleImageType[] $types
 * @property User $user
 * @property SplatoonVersion2|null $version
 * @property Weapon2|null $weapon
 */
final class Battle2 extends ActiveRecord
{
    use Battle2JsonTrait;
    use Battle2Trait;
    use RoughCountTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle2';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            RemoteAddrBehavior::class,
            RemotePortBehavior::class,
            [
                'class' => NowIfBlankBehavior::class,
                'attribute' => 'end_at',
            ],
            [
                'class' => ClientUuidBehavior::class,
                'namespace' => '15de9082-1c7b-11e7-8f94-001b21a098c2',
            ],
            KillRatioBehavior::class,
            KillRateBehavior::class,
            Battle2VersionBehavior::class,
            Battle2PeriodBehavior::class,
            [
                'class' => AttributeBehavior::class,
                'attributes' => [
                    'beforeUpdate' => ['is_automated', 'use_for_entire'],
                ],
                'value' => false,
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['lobby_id', 'mode_id', 'rule_id', 'map_id', 'weapon_id', 'is_win', 'is_knockout', 'level', 'level_after', 'rank_id', 'rank_exp', 'rank_after_id', 'rank_after_exp', 'rank_in_team', 'kill', 'death', 'max_kill_combo', 'max_kill_streak', 'my_point', 'my_team_point', 'his_team_point', 'my_team_percent', 'his_team_percent', 'my_team_count', 'his_team_count', 'my_team_color_hue', 'his_team_color_hue', 'my_team_color_rgb', 'his_team_color_rgb', 'cash', 'cash_after', 'note', 'private_note', 'link_url', 'period', 'bonus_id', 'env_id', 'ua_variables', 'ua_custom', 'agent_game_version_id', 'agent_game_version_date', 'agent_id', 'start_at', 'kill_or_assist', 'special', 'gender_id', 'fest_title_id', 'fest_exp', 'fest_title_after_id', 'fest_exp_after', 'splatnet_number', 'my_team_id', 'his_team_id', 'estimate_gachi_power', 'league_point', 'my_team_estimate_league_point', 'his_team_estimate_league_point', 'fest_power', 'my_team_estimate_fest_power', 'his_team_estimate_fest_power', 'headgear_id', 'clothing_id', 'shoes_id', 'star_rank', 'my_team_fest_theme_id', 'his_team_fest_theme_id', 'x_power', 'x_power_after', 'estimate_x_power', 'species_id', 'special_battle_id', 'my_team_nickname_id', 'his_team_nickname_id', 'clout', 'total_clout', 'total_clout_after', 'synergy_bonus', 'my_team_win_streak', 'his_team_win_streak', 'freshness'], 'default', 'value' => null],
            [['has_disconnect'], 'default', 'value' => 0],
            [['user_id', 'client_uuid'], 'required'],
            [['user_id', 'lobby_id', 'mode_id', 'rule_id', 'map_id', 'weapon_id', 'level', 'level_after', 'rank_id', 'rank_exp', 'rank_after_id', 'rank_after_exp', 'rank_in_team', 'kill', 'death', 'max_kill_combo', 'max_kill_streak', 'my_point', 'my_team_point', 'his_team_point', 'my_team_count', 'his_team_count', 'my_team_color_hue', 'his_team_color_hue', 'cash', 'cash_after', 'period', 'version_id', 'bonus_id', 'env_id', 'agent_game_version_id', 'agent_id', 'remote_port', 'kill_or_assist', 'special', 'gender_id', 'fest_title_id', 'fest_exp', 'fest_title_after_id', 'fest_exp_after', 'splatnet_number', 'estimate_gachi_power', 'my_team_estimate_league_point', 'his_team_estimate_league_point', 'my_team_estimate_fest_power', 'his_team_estimate_fest_power', 'headgear_id', 'clothing_id', 'shoes_id', 'star_rank', 'my_team_fest_theme_id', 'his_team_fest_theme_id', 'estimate_x_power', 'species_id', 'special_battle_id', 'my_team_nickname_id', 'his_team_nickname_id', 'clout', 'total_clout', 'total_clout_after', 'my_team_win_streak', 'his_team_win_streak'], 'default', 'value' => null],
            [['user_id', 'lobby_id', 'mode_id', 'rule_id', 'map_id', 'weapon_id', 'level', 'level_after', 'rank_id', 'rank_exp', 'rank_after_id', 'rank_after_exp', 'rank_in_team', 'kill', 'death', 'max_kill_combo', 'max_kill_streak', 'my_point', 'my_team_point', 'his_team_point', 'my_team_count', 'his_team_count', 'my_team_color_hue', 'his_team_color_hue', 'cash', 'cash_after', 'period', 'version_id', 'bonus_id', 'env_id', 'agent_game_version_id', 'agent_id', 'remote_port', 'kill_or_assist', 'special', 'gender_id', 'fest_title_id', 'fest_exp', 'fest_title_after_id', 'fest_exp_after', 'splatnet_number', 'estimate_gachi_power', 'my_team_estimate_league_point', 'his_team_estimate_league_point', 'my_team_estimate_fest_power', 'his_team_estimate_fest_power', 'headgear_id', 'clothing_id', 'shoes_id', 'star_rank', 'my_team_fest_theme_id', 'his_team_fest_theme_id', 'estimate_x_power', 'species_id', 'special_battle_id', 'my_team_nickname_id', 'his_team_nickname_id', 'clout', 'total_clout', 'total_clout_after', 'my_team_win_streak', 'his_team_win_streak'], 'integer'],
            [['is_win', 'is_knockout', 'is_automated', 'use_for_entire', 'has_disconnect'], 'boolean'],
            [['kill_ratio', 'kill_rate', 'my_team_percent', 'his_team_percent', 'league_point', 'fest_power', 'x_power', 'x_power_after', 'synergy_bonus', 'freshness'], 'number'],
            [['note', 'private_note', 'link_url', 'client_uuid', 'ua_custom', 'remote_addr'], 'string'],
            [['ua_variables', 'start_at', 'end_at', 'created_at', 'updated_at'], 'safe'],
            [['my_team_color_rgb', 'his_team_color_rgb'], 'string', 'max' => 6],
            [['agent_game_version_date'], 'string', 'max' => 32],
            [['my_team_id', 'his_team_id'], 'string', 'max' => 16],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => Agent::class, 'targetAttribute' => ['agent_id' => 'id']],
            [['env_id'], 'exist', 'skipOnError' => true, 'targetClass' => Environment::class, 'targetAttribute' => ['env_id' => 'id']],
            [['fest_title_id'], 'exist', 'skipOnError' => true, 'targetClass' => FestTitle::class, 'targetAttribute' => ['fest_title_id' => 'id']],
            [['fest_title_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => FestTitle::class, 'targetAttribute' => ['fest_title_after_id' => 'id']],
            [['headgear_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration2::class, 'targetAttribute' => ['headgear_id' => 'id']],
            [['clothing_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration2::class, 'targetAttribute' => ['clothing_id' => 'id']],
            [['shoes_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration2::class, 'targetAttribute' => ['shoes_id' => 'id']],
            [['gender_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gender::class, 'targetAttribute' => ['gender_id' => 'id']],
            [['lobby_id'], 'exist', 'skipOnError' => true, 'targetClass' => Lobby2::class, 'targetAttribute' => ['lobby_id' => 'id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map2::class, 'targetAttribute' => ['map_id' => 'id']],
            [['mode_id'], 'exist', 'skipOnError' => true, 'targetClass' => Mode2::class, 'targetAttribute' => ['mode_id' => 'id']],
            [['rank_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank2::class, 'targetAttribute' => ['rank_id' => 'id']],
            [['rank_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank2::class, 'targetAttribute' => ['rank_after_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule2::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['special_battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => SpecialBattle2::class, 'targetAttribute' => ['special_battle_id' => 'id']],
            [['species_id'], 'exist', 'skipOnError' => true, 'targetClass' => Species2::class, 'targetAttribute' => ['species_id' => 'id']],
            [['my_team_fest_theme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest2Theme::class, 'targetAttribute' => ['my_team_fest_theme_id' => 'id']],
            [['his_team_fest_theme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest2Theme::class, 'targetAttribute' => ['his_team_fest_theme_id' => 'id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion2::class, 'targetAttribute' => ['version_id' => 'id']],
            [['agent_game_version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion2::class, 'targetAttribute' => ['agent_game_version_id' => 'id']],
            [['my_team_nickname_id'], 'exist', 'skipOnError' => true, 'targetClass' => TeamNickname2::class, 'targetAttribute' => ['my_team_nickname_id' => 'id']],
            [['his_team_nickname_id'], 'exist', 'skipOnError' => true, 'targetClass' => TeamNickname2::class, 'targetAttribute' => ['his_team_nickname_id' => 'id']],
            [['bonus_id'], 'exist', 'skipOnError' => true, 'targetClass' => TurfwarWinBonus2::class, 'targetAttribute' => ['bonus_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
            ...$this->rangeRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'lobby_id' => 'Lobby ID',
            'mode_id' => 'Mode ID',
            'rule_id' => 'Rule ID',
            'map_id' => 'Map ID',
            'weapon_id' => 'Weapon ID',
            'is_win' => 'Is Win',
            'is_knockout' => 'Is Knockout',
            'level' => 'Level',
            'level_after' => 'Level After',
            'rank_id' => 'Rank ID',
            'rank_exp' => 'Rank Exp',
            'rank_after_id' => 'Rank After ID',
            'rank_after_exp' => 'Rank After Exp',
            'rank_in_team' => 'Rank In Team',
            'kill' => 'Kill',
            'death' => 'Death',
            'kill_ratio' => 'Kill Ratio',
            'kill_rate' => 'Kill Rate',
            'max_kill_combo' => 'Max Kill Combo',
            'max_kill_streak' => 'Max Kill Streak',
            'my_point' => 'My Point',
            'my_team_point' => 'My Team Point',
            'his_team_point' => 'His Team Point',
            'my_team_percent' => 'My Team Percent',
            'his_team_percent' => 'His Team Percent',
            'my_team_count' => 'My Team Count',
            'his_team_count' => 'His Team Count',
            'my_team_color_hue' => 'My Team Color Hue',
            'his_team_color_hue' => 'His Team Color Hue',
            'my_team_color_rgb' => 'My Team Color Rgb',
            'his_team_color_rgb' => 'His Team Color Rgb',
            'cash' => 'Cash',
            'cash_after' => 'Cash After',
            'note' => 'Note',
            'private_note' => 'Private Note',
            'link_url' => 'Link Url',
            'period' => 'Period',
            'version_id' => 'Version ID',
            'bonus_id' => 'Bonus ID',
            'env_id' => 'Env ID',
            'client_uuid' => 'Client Uuid',
            'ua_variables' => 'Ua Variables',
            'ua_custom' => 'Ua Custom',
            'agent_game_version_id' => 'Agent Game Version ID',
            'agent_game_version_date' => 'Agent Game Version Date',
            'agent_id' => 'Agent ID',
            'is_automated' => 'Is Automated',
            'use_for_entire' => 'Use For Entire',
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'kill_or_assist' => 'Kill Or Assist',
            'special' => 'Special',
            'gender_id' => 'Gender ID',
            'fest_title_id' => 'Fest Title ID',
            'fest_exp' => 'Fest Exp',
            'fest_title_after_id' => 'Fest Title After ID',
            'fest_exp_after' => 'Fest Exp After',
            'splatnet_number' => 'Splatnet Number',
            'my_team_id' => 'My Team ID',
            'his_team_id' => 'His Team ID',
            'estimate_gachi_power' => 'Estimate Gachi Power',
            'league_point' => 'League Point',
            'my_team_estimate_league_point' => 'My Team Estimate League Point',
            'his_team_estimate_league_point' => 'His Team Estimate League Point',
            'fest_power' => 'Fest Power',
            'my_team_estimate_fest_power' => 'My Team Estimate Fest Power',
            'his_team_estimate_fest_power' => 'His Team Estimate Fest Power',
            'headgear_id' => 'Headgear ID',
            'clothing_id' => 'Clothing ID',
            'shoes_id' => 'Shoes ID',
            'star_rank' => 'Star Rank',
            'my_team_fest_theme_id' => 'My Team Fest Theme ID',
            'his_team_fest_theme_id' => 'His Team Fest Theme ID',
            'x_power' => 'X Power',
            'x_power_after' => 'X Power After',
            'estimate_x_power' => 'Estimate X Power',
            'species_id' => 'Species ID',
            'special_battle_id' => 'Special Battle ID',
            'my_team_nickname_id' => 'My Team Nickname ID',
            'his_team_nickname_id' => 'His Team Nickname ID',
            'clout' => 'Clout',
            'total_clout' => 'Total Clout',
            'total_clout_after' => 'Total Clout After',
            'synergy_bonus' => 'Synergy Bonus',
            'my_team_win_streak' => 'My Team Win Streak',
            'his_team_win_streak' => 'His Team Win Streak',
            'freshness' => 'Freshness',
            'has_disconnect' => 'Has Disconnect',
            ...$this->translatedLabels(),
        ];
    }

    /**
     * @return ActiveQuery<Agent>
     */
    public function getAgent(): ActiveQuery
    {
        return $this->hasOne(Agent::class, ['id' => 'agent_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getAgentGameVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion2::class, ['id' => 'agent_game_version_id']);
    }

    /**
     * @return ActiveQuery<Battle2Splatnet>
     */
    public function getBattle2Splatnet(): ActiveQuery
    {
        return $this->hasOne(Battle2Splatnet::class, ['id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleDeathReason2>
     */
    public function getBattleDeathReason2s(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason2::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleEvents2>
     */
    public function getBattleEvents2(): ActiveQuery
    {
        return $this->hasOne(BattleEvents2::class, ['id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImage2>
     */
    public function getBattleImage2s(): ActiveQuery
    {
        return $this->hasMany(BattleImage2::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayer2s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<TurfwarWinBonus2>
     */
    public function getBonus(): ActiveQuery
    {
        return $this->hasOne(TurfwarWinBonus2::class, ['id' => 'bonus_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getClothing(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'clothing_id']);
    }

    /**
     * @return ActiveQuery<Environment>
     */
    public function getEnv(): ActiveQuery
    {
        return $this->hasOne(Environment::class, ['id' => 'env_id']);
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getFestTitle(): ActiveQuery
    {
        return $this->hasOne(FestTitle::class, ['id' => 'fest_title_id']);
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getFestTitleAfter(): ActiveQuery
    {
        return $this->hasOne(FestTitle::class, ['id' => 'fest_title_after_id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getHeadgear(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'headgear_id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Theme>
     */
    public function getHisTeamFestTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest2Theme::class, ['id' => 'his_team_fest_theme_id']);
    }

    /**
     * @return ActiveQuery<TeamNickname2>
     */
    public function getHisTeamNickname(): ActiveQuery
    {
        return $this->hasOne(TeamNickname2::class, ['id' => 'his_team_nickname_id']);
    }

    /**
     * @return ActiveQuery<Lobby2>
     */
    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby2::class, ['id' => 'lobby_id']);
    }

    /**
     * @return ActiveQuery<Map2>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map2::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Mode2>
     */
    public function getMode(): ActiveQuery
    {
        return $this->hasOne(Mode2::class, ['id' => 'mode_id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Theme>
     */
    public function getMyTeamFestTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest2Theme::class, ['id' => 'my_team_fest_theme_id']);
    }

    /**
     * @return ActiveQuery<TeamNickname2>
     */
    public function getMyTeamNickname(): ActiveQuery
    {
        return $this->hasOne(TeamNickname2::class, ['id' => 'my_team_nickname_id']);
    }

    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRank(): ActiveQuery
    {
        return $this->hasOne(Rank2::class, ['id' => 'rank_id']);
    }

    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRankAfter(): ActiveQuery
    {
        return $this->hasOne(Rank2::class, ['id' => 'rank_after_id']);
    }

    /**
     * @return ActiveQuery<DeathReason2>
     */
    public function getReasons(): ActiveQuery
    {
        return $this->hasMany(DeathReason2::class, ['id' => 'reason_id'])->viaTable('battle_death_reason2', ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule2>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getShoes(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'shoes_id']);
    }

    /**
     * @return ActiveQuery<SpecialBattle2>
     */
    public function getSpecialBattle(): ActiveQuery
    {
        return $this->hasOne(SpecialBattle2::class, ['id' => 'special_battle_id']);
    }

    /**
     * @return ActiveQuery<Species2>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species2::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<BattleImageType>
     */
    public function getTypes(): ActiveQuery
    {
        return $this->hasMany(BattleImageType::class, ['id' => 'type_id'])->viaTable('battle_image2', ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion2::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    #[Override]
    public static function find(): Battle2Query
    {
        return new Battle2Query(self::class);
    }
}
