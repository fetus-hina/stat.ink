<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\BattleQuery;
use app\models\traits\BattleJsonTrait;
use app\models\traits\BattleTrait;
use app\models\traits\RoughCountTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "battle".
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $rule_id
 * @property int|null $map_id
 * @property int|null $weapon_id
 * @property int|null $level
 * @property int|null $rank_id
 * @property bool|null $is_win
 * @property int|null $rank_in_team
 * @property int|null $kill
 * @property int|null $death
 * @property-read string|null $start_at
 * @property-write string|ExpressionInterface|null $start_at
 * @property-read string|null $end_at
 * @property-write string|ExpressionInterface|null $end_at
 * @property-read string $at
 * @property-write string|ExpressionInterface $at
 * @property int|null $agent_id
 * @property int|null $level_after
 * @property int|null $rank_after_id
 * @property int|null $rank_exp
 * @property int|null $rank_exp_after
 * @property int|null $cash
 * @property int|null $cash_after
 * @property int|null $lobby_id
 * @property-read numeric-string|null $kill_ratio
 * @property-write float|string|null $kill_ratio
 * @property int|null $gender_id
 * @property int|null $fest_title_id
 * @property int|null $my_team_color_hue
 * @property int|null $his_team_color_hue
 * @property string|null $my_team_color_rgb
 * @property string|null $his_team_color_rgb
 * @property int|null $my_point
 * @property int|null $my_team_final_point
 * @property int|null $his_team_final_point
 * @property-read numeric-string|null $my_team_final_percent
 * @property-write float|string|null $my_team_final_percent
 * @property-read numeric-string|null $his_team_final_percent
 * @property-write float|string|null $his_team_final_percent
 * @property bool|null $is_knock_out
 * @property int|null $my_team_count
 * @property int|null $his_team_count
 * @property int $period
 * @property string|null $ua_custom
 * @property int|null $env_id
 * @property int|null $fest_title_after_id
 * @property int|null $fest_exp
 * @property int|null $fest_exp_after
 * @property bool $is_automated
 * @property int|null $headgear_id
 * @property int|null $clothing_id
 * @property int|null $shoes_id
 * @property string|null $link_url
 * @property string|null $note
 * @property string|null $private_note
 * @property int|null $my_team_power
 * @property int|null $his_team_power
 * @property int|null $fest_power
 * @property int|null $version_id
 * @property string|null $client_uuid
 * @property array<mixed>|null $ua_variables
 * @property int|null $agent_game_version_id
 * @property string|null $agent_game_version_date
 * @property int|null $max_kill_combo
 * @property int|null $max_kill_streak
 * @property bool $use_for_entire
 * @property int|null $bonus_id
 *
 * @property Agent|null $agent
 * @property SplatoonVersion|null $agentGameVersion
 * @property BattleDeathReason[] $battleDeathReasons
 * @property BattleImage[] $battleImages
 * @property BattlePlayer[] $battlePlayers
 * @property TurfwarWinBonus|null $bonus
 * @property GearConfiguration|null $clothing
 * @property Environment|null $env
 * @property FestTitle|null $festTitle
 * @property FestTitle|null $festTitleAfter
 * @property Gender|null $gender
 * @property GearConfiguration|null $headgear
 * @property Lobby|null $lobby
 * @property Map|null $map
 * @property Rank|null $rank
 * @property Rank|null $rankAfter
 * @property DeathReason[] $reasons
 * @property Rule|null $rule
 * @property GearConfiguration|null $shoes
 * @property User $user
 * @property SplatoonVersion|null $version
 * @property Weapon|null $weapon
 */
final class Battle extends ActiveRecord
{
    use BattleJsonTrait;
    use BattleTrait;
    use RoughCountTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rule_id', 'map_id', 'weapon_id', 'level', 'rank_id', 'is_win', 'rank_in_team', 'kill', 'death', 'start_at', 'end_at', 'agent_id', 'level_after', 'rank_after_id', 'rank_exp', 'rank_exp_after', 'cash', 'cash_after', 'lobby_id', 'kill_ratio', 'gender_id', 'fest_title_id', 'my_team_color_hue', 'his_team_color_hue', 'my_team_color_rgb', 'his_team_color_rgb', 'my_point', 'my_team_final_point', 'his_team_final_point', 'my_team_final_percent', 'his_team_final_percent', 'is_knock_out', 'my_team_count', 'his_team_count', 'ua_custom', 'env_id', 'fest_title_after_id', 'fest_exp', 'fest_exp_after', 'headgear_id', 'clothing_id', 'shoes_id', 'link_url', 'note', 'private_note', 'my_team_power', 'his_team_power', 'fest_power', 'version_id', 'client_uuid', 'ua_variables', 'agent_game_version_id', 'agent_game_version_date', 'max_kill_combo', 'max_kill_streak', 'bonus_id'], 'default', 'value' => null],
            [['is_automated', 'use_for_entire'], 'default', 'value' => 0],
            [['user_id', 'at', 'period'], 'required'],
            [['user_id', 'rule_id', 'map_id', 'weapon_id', 'level', 'rank_id', 'rank_in_team', 'kill', 'death', 'agent_id', 'level_after', 'rank_after_id', 'rank_exp', 'rank_exp_after', 'cash', 'cash_after', 'lobby_id', 'gender_id', 'fest_title_id', 'my_team_color_hue', 'his_team_color_hue', 'my_point', 'my_team_final_point', 'his_team_final_point', 'my_team_count', 'his_team_count', 'period', 'env_id', 'fest_title_after_id', 'fest_exp', 'fest_exp_after', 'headgear_id', 'clothing_id', 'shoes_id', 'my_team_power', 'his_team_power', 'fest_power', 'version_id', 'agent_game_version_id', 'max_kill_combo', 'max_kill_streak', 'bonus_id'], 'default', 'value' => null],
            [['user_id', 'rule_id', 'map_id', 'weapon_id', 'level', 'rank_id', 'rank_in_team', 'kill', 'death', 'agent_id', 'level_after', 'rank_after_id', 'rank_exp', 'rank_exp_after', 'cash', 'cash_after', 'lobby_id', 'gender_id', 'fest_title_id', 'my_team_color_hue', 'his_team_color_hue', 'my_point', 'my_team_final_point', 'his_team_final_point', 'my_team_count', 'his_team_count', 'period', 'env_id', 'fest_title_after_id', 'fest_exp', 'fest_exp_after', 'headgear_id', 'clothing_id', 'shoes_id', 'my_team_power', 'his_team_power', 'fest_power', 'version_id', 'agent_game_version_id', 'max_kill_combo', 'max_kill_streak', 'bonus_id'], 'integer'],
            [['is_win', 'is_knock_out', 'is_automated', 'use_for_entire'], 'boolean'],
            [['start_at', 'end_at', 'at', 'ua_variables'], 'safe'],
            [['kill_ratio', 'my_team_final_percent', 'his_team_final_percent'], 'number'],
            [['ua_custom', 'link_url', 'note', 'private_note'], 'string'],
            [['my_team_color_rgb', 'his_team_color_rgb'], 'string', 'max' => 6],
            [['client_uuid', 'agent_game_version_date'], 'string', 'max' => 64],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => Agent::class, 'targetAttribute' => ['agent_id' => 'id']],
            [['env_id'], 'exist', 'skipOnError' => true, 'targetClass' => Environment::class, 'targetAttribute' => ['env_id' => 'id']],
            [['fest_title_id'], 'exist', 'skipOnError' => true, 'targetClass' => FestTitle::class, 'targetAttribute' => ['fest_title_id' => 'id']],
            [['fest_title_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => FestTitle::class, 'targetAttribute' => ['fest_title_after_id' => 'id']],
            [['headgear_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration::class, 'targetAttribute' => ['headgear_id' => 'id']],
            [['clothing_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration::class, 'targetAttribute' => ['clothing_id' => 'id']],
            [['shoes_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration::class, 'targetAttribute' => ['shoes_id' => 'id']],
            [['gender_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gender::class, 'targetAttribute' => ['gender_id' => 'id']],
            [['lobby_id'], 'exist', 'skipOnError' => true, 'targetClass' => Lobby::class, 'targetAttribute' => ['lobby_id' => 'id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map::class, 'targetAttribute' => ['map_id' => 'id']],
            [['rank_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank::class, 'targetAttribute' => ['rank_id' => 'id']],
            [['rank_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank::class, 'targetAttribute' => ['rank_after_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion::class, 'targetAttribute' => ['version_id' => 'id']],
            [['agent_game_version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion::class, 'targetAttribute' => ['agent_game_version_id' => 'id']],
            [['bonus_id'], 'exist', 'skipOnError' => true, 'targetClass' => TurfwarWinBonus::class, 'targetAttribute' => ['bonus_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
            ...$this->formatRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'rule_id' => 'Rule ID',
            'map_id' => 'Map ID',
            'weapon_id' => 'Weapon ID',
            'level' => 'Level',
            'rank_id' => 'Rank ID',
            'is_win' => 'Is Win',
            'rank_in_team' => 'Rank In Team',
            'kill' => 'Kill',
            'death' => 'Death',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'at' => 'At',
            'agent_id' => 'Agent ID',
            'level_after' => 'Level After',
            'rank_after_id' => 'Rank After ID',
            'rank_exp' => 'Rank Exp',
            'rank_exp_after' => 'Rank Exp After',
            'cash' => 'Cash',
            'cash_after' => 'Cash After',
            'lobby_id' => 'Lobby ID',
            'kill_ratio' => 'Kill Ratio',
            'gender_id' => 'Gender ID',
            'fest_title_id' => 'Fest Title ID',
            'my_team_color_hue' => 'My Team Color Hue',
            'his_team_color_hue' => 'His Team Color Hue',
            'my_team_color_rgb' => 'My Team Color Rgb',
            'his_team_color_rgb' => 'His Team Color Rgb',
            'my_point' => 'My Point',
            'my_team_final_point' => 'My Team Final Point',
            'his_team_final_point' => 'His Team Final Point',
            'my_team_final_percent' => 'My Team Final Percent',
            'his_team_final_percent' => 'His Team Final Percent',
            'is_knock_out' => 'Is Knock Out',
            'my_team_count' => 'My Team Count',
            'his_team_count' => 'His Team Count',
            'period' => 'Period',
            'ua_custom' => 'Ua Custom',
            'env_id' => 'Env ID',
            'fest_title_after_id' => 'Fest Title After ID',
            'fest_exp' => 'Fest Exp',
            'fest_exp_after' => 'Fest Exp After',
            'is_automated' => 'Is Automated',
            'headgear_id' => 'Headgear ID',
            'clothing_id' => 'Clothing ID',
            'shoes_id' => 'Shoes ID',
            'link_url' => 'Link Url',
            'note' => 'Note',
            'private_note' => 'Private Note',
            'my_team_power' => 'My Team Power',
            'his_team_power' => 'His Team Power',
            'fest_power' => 'Fest Power',
            'version_id' => 'Version ID',
            'client_uuid' => 'Client Uuid',
            'ua_variables' => 'Ua Variables',
            'agent_game_version_id' => 'Agent Game Version ID',
            'agent_game_version_date' => 'Agent Game Version Date',
            'max_kill_combo' => 'Max Kill Combo',
            'max_kill_streak' => 'Max Kill Streak',
            'use_for_entire' => 'Use For Entire',
            'bonus_id' => 'Bonus ID',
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
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getAgentGameVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'agent_game_version_id']);
    }

    /**
     * @return ActiveQuery<BattleDeathReason>
     */
    public function getBattleDeathReasons(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImages(): ActiveQuery
    {
        return $this->hasMany(BattleImage::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getBattlePlayers(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<TurfwarWinBonus>
     */
    public function getBonus(): ActiveQuery
    {
        return $this->hasOne(TurfwarWinBonus::class, ['id' => 'bonus_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getClothing(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'clothing_id']);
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
     * @return ActiveQuery<GearConfiguration>
     */
    public function getHeadgear(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'headgear_id']);
    }

    /**
     * @return ActiveQuery<Lobby>
     */
    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby::class, ['id' => 'lobby_id']);
    }

    /**
     * @return ActiveQuery<Map>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Rank>
     */
    public function getRank(): ActiveQuery
    {
        return $this->hasOne(Rank::class, ['id' => 'rank_id']);
    }

    /**
     * @return ActiveQuery<Rank>
     */
    public function getRankAfter(): ActiveQuery
    {
        return $this->hasOne(Rank::class, ['id' => 'rank_after_id']);
    }

    /**
     * @return ActiveQuery<DeathReason>
     */
    public function getReasons(): ActiveQuery
    {
        return $this->hasMany(DeathReason::class, ['id' => 'reason_id'])->viaTable('battle_death_reason', ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getShoes(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'shoes_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id']);
    }

    #[Override]
    public static function find(): BattleQuery
    {
        return new BattleQuery(self::class);
    }
}
