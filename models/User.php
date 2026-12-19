<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\RoughCountTrait;
use app\models\traits\UserApiKeyTrait;
use app\models\traits\UserBlackoutTrait;
use app\models\traits\UserIconTrait;
use app\models\traits\UserIdentityTrait;
use app\models\traits\UserIntegrationTrait;
use app\models\traits\UserJsonExportTrait;
use app\models\traits\UserJsonTrait;
use app\models\traits\UserLoginTrait;
use app\models\traits\UserPasskeyTrait;
use app\models\traits\UserPasswordTrait;
use app\models\traits\UserSplatoon1Trait;
use app\models\traits\UserSplatoon2Trait;
use app\models\traits\UserTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;
use yii\web\IdentityInterface;

/**
 * This is the model class for table "user".
 *
 * @property int $id
 * @property string $name
 * @property string $screen_name
 * @property string|null $password
 * @property string $api_key
 * @property-read string $join_at
 * @property-write string|ExpressionInterface $join_at
 * @property string|null $nnid
 * @property string|null $twitter
 * @property int|null $ikanakama
 * @property int|null $env_id
 * @property string $blackout
 * @property string|null $sw_friend_code
 * @property int|null $ikanakama2
 * @property int $region_id
 * @property string|null $blackout_list
 * @property int $link_mode_id
 * @property string|null $email
 * @property int|null $email_lang_id
 * @property bool $apikey_password_reset
 * @property bool $hide_data_on_toppage
 *
 * @property Battle2[] $battle2s
 * @property Battle3PlayedWith[] $battle3PlayedWiths
 * @property Battle3[] $battle3s
 * @property Battle[] $battles
 * @property SalmonBoss3[] $bosses
 * @property Language|null $emailLang
 * @property Environment|null $env
 * @property SalmonKing3[] $kings
 * @property LinkMode $linkMode
 * @property Lobby3[] $lobbies
 * @property Lobby3[] $lobbies0
 * @property LoginWithDiscord|null $loginWithDiscord
 * @property LoginWithGoogle|null $loginWithGoogle
 * @property LoginWithTwitter|null $loginWithTwitter
 * @property SalmonMap3[] $maps
 * @property PasskeyChallenge[] $passkeyChallenges
 * @property Region $region
 * @property TricolorRole3[] $roles
 * @property Rule3[] $rules
 * @property Rule3[] $rules0
 * @property Salmon2[] $salmon2s
 * @property Salmon3PlayedWith[] $salmon3PlayedWiths
 * @property Salmon3UserStatsEvent[] $salmon3UserStatsEvents
 * @property Salmon3UserStatsGoldenEggIndividualHistogram[] $salmon3UserStatsGoldenEggIndividualHistograms
 * @property Salmon3UserStatsGoldenEggTeamHistogram[] $salmon3UserStatsGoldenEggTeamHistograms
 * @property Salmon3UserStatsGoldenEgg[] $salmon3UserStatsGoldenEggs
 * @property Salmon3UserStatsPlayedWith[] $salmon3UserStatsPlayedWiths
 * @property Salmon3UserStatsSpecial[] $salmon3UserStatsSpecials
 * @property Salmon3UserStatsWeapon[] $salmon3UserStatsWeapons
 * @property Salmon3[] $salmon3s
 * @property SalmonExportJson3|null $salmonExportJson3
 * @property SalmonStats2[] $salmonStats2s
 * @property SalmonSchedule3[] $schedules
 * @property SalmonSchedule3[] $schedules0
 * @property Slack[] $slacks
 * @property Special3[] $specials
 * @property Special3[] $specials0
 * @property Splatnet2UserMap[] $splatnet2UserMaps
 * @property SalmonMap3[] $stages
 * @property UserAuthKey[] $userAuthKeys
 * @property UserBadge3Adjust|null $userBadge3Adjust
 * @property UserBadge3BossSalmonid[] $userBadge3BossSalmons
 * @property UserBadge3EggsecutiveReached[] $userBadge3EggsecutiveReacheds
 * @property UserBadge3KingSalmonid[] $userBadge3KingSalmons
 * @property UserBadge3Rule[] $userBadge3Rules
 * @property UserBadge3SeriesWin[] $userBadge3SeriesWins
 * @property UserBadge3Special[] $userBadge3Specials
 * @property UserBadge3Tricolor[] $userBadge3Tricolors
 * @property UserExportJson3|null $userExportJson3
 * @property UserIcon|null $userIcon
 * @property UserLoginHistory[] $userLoginHistories
 * @property UserPasskeyUser|null $userPasskeyUser
 * @property UserPasswordRecoveryKey[] $userPasswordRecoveryKeys
 * @property UserStat|null $userStat
 * @property UserStat2|null $userStat2
 * @property UserStat3XMatch[] $userStat3XMatches
 * @property UserStat3[] $userStat3s
 * @property UserStatBigrun3[] $userStatBigrun3s
 * @property UserStatEggstraWork3[] $userStatEggstraWork3s
 * @property UserStatSalmon3|null $userStatSalmon3
 * @property UserWeapon2[] $userWeapon2s
 * @property UserWeapon3[] $userWeapon3s
 * @property UserWeapon[] $userWeapons
 * @property SalmonWeapon3[] $weapons
 * @property Weapon[] $weapons0
 * @property Weapon2[] $weapons1
 * @property Weapon3[] $weapons2
 */
class User extends ActiveRecord implements IdentityInterface
{
    use RoughCountTrait;
    use UserApiKeyTrait;
    use UserBlackoutTrait;
    use UserIconTrait;
    use UserIdentityTrait;
    use UserIntegrationTrait;
    use UserJsonExportTrait;
    use UserJsonTrait;
    use UserLoginTrait;
    use UserPasskeyTrait;
    use UserPasswordTrait;
    use UserSplatoon1Trait;
    use UserSplatoon2Trait;
    use UserTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'user';
    }

    #[Override]
    public function rules(): array
    {
        return [
            ...$this->normalizeRules(),
            [['password', 'nnid', 'twitter', 'ikanakama', 'env_id', 'sw_friend_code', 'ikanakama2', 'email', 'email_lang_id'], 'default', 'value' => null],
            [['blackout'], 'default', 'value' => 'no'],
            [['region_id'], 'default', 'value' => 1],
            [['blackout_list'], 'default', 'value' => 'not-friend'],
            [['link_mode_id'], 'default', 'value' => 2],
            [['apikey_password_reset', 'hide_data_on_toppage'], 'default', 'value' => 0],
            [['name', 'screen_name', 'api_key', 'join_at'], 'required'],
            [['join_at'], 'safe'],
            [['ikanakama', 'env_id', 'ikanakama2', 'region_id', 'link_mode_id', 'email_lang_id'], 'default', 'value' => null],
            [['ikanakama', 'env_id', 'ikanakama2', 'region_id', 'link_mode_id', 'email_lang_id'], 'integer'],
            [['blackout', 'blackout_list'], 'string'],
            [['apikey_password_reset', 'hide_data_on_toppage'], 'boolean'],
            [['name', 'screen_name', 'twitter'], 'string', 'max' => 15],
            [['password'], 'string', 'max' => 255],
            [['api_key'], 'string', 'max' => 43],
            [['nnid'], 'string', 'max' => 16],
            [['sw_friend_code'], 'string', 'max' => 12],
            [['email'], 'string', 'max' => 254],
            [['api_key'], 'unique'],
            [['screen_name'], 'unique'],
            [['env_id'], 'exist', 'skipOnError' => true, 'targetClass' => Environment::class, 'targetAttribute' => ['env_id' => 'id']],
            [['email_lang_id'], 'exist', 'skipOnError' => true, 'targetClass' => Language::class, 'targetAttribute' => ['email_lang_id' => 'id']],
            [['link_mode_id'], 'exist', 'skipOnError' => true, 'targetClass' => LinkMode::class, 'targetAttribute' => ['link_mode_id' => 'id']],
            [['region_id'], 'exist', 'skipOnError' => true, 'targetClass' => Region::class, 'targetAttribute' => ['region_id' => 'id']],
            [['blackout'], 'in', 'range' => ['no', 'not-private', 'not-friend', 'always']],
            [['blackout_list'], 'in', 'range' => ['no', 'not-private', 'not-friend', 'always']],
            ...$this->formatRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'screen_name' => 'Screen Name',
            'password' => 'Password',
            'api_key' => 'Api Key',
            'join_at' => 'Join At',
            'nnid' => 'Nnid',
            'twitter' => 'Twitter',
            'ikanakama' => 'Ikanakama',
            'env_id' => 'Env ID',
            'blackout' => 'Blackout',
            'sw_friend_code' => 'Sw Friend Code',
            'ikanakama2' => 'Ikanakama2',
            'region_id' => 'Region ID',
            'blackout_list' => 'Blackout List',
            'link_mode_id' => 'Link Mode ID',
            'email' => 'Email',
            'email_lang_id' => 'Email Lang ID',
            'apikey_password_reset' => 'Apikey Password Reset',
            'hide_data_on_toppage' => 'Hide Data On Toppage',
            ...$this->translatedLabels(),
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3PlayedWith>
     */
    public function getBattle3PlayedWiths(): ActiveQuery
    {
        return $this->hasMany(Battle3PlayedWith::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonBoss3>
     */
    public function getBosses(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss3::class, ['id' => 'boss_id'])->viaTable('user_badge3_boss_salmonid', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getEmailLang(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'email_lang_id']);
    }

    /**
     * @return ActiveQuery<Environment>
     */
    public function getEnv(): ActiveQuery
    {
        return $this->hasOne(Environment::class, ['id' => 'env_id']);
    }

    /**
     * @return ActiveQuery<SalmonKing3>
     */
    public function getKings(): ActiveQuery
    {
        return $this->hasMany(SalmonKing3::class, ['id' => 'king_id'])->viaTable('user_badge3_king_salmonid', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LinkMode>
     */
    public function getLinkMode(): ActiveQuery
    {
        return $this->hasOne(LinkMode::class, ['id' => 'link_mode_id']);
    }

    /**
     * @return ActiveQuery<Lobby3>
     */
    public function getLobbies(): ActiveQuery
    {
        return $this->hasMany(Lobby3::class, ['id' => 'lobby_id'])->viaTable('user_badge3_series_win', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Lobby3>
     */
    public function getLobbies0(): ActiveQuery
    {
        return $this->hasMany(Lobby3::class, ['id' => 'lobby_id'])->viaTable('user_stat3', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LoginWithDiscord>
     */
    public function getLoginWithDiscord(): ActiveQuery
    {
        return $this->hasOne(LoginWithDiscord::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LoginWithGoogle>
     */
    public function getLoginWithGoogle(): ActiveQuery
    {
        return $this->hasOne(LoginWithGoogle::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LoginWithTwitter>
     */
    public function getLoginWithTwitter(): ActiveQuery
    {
        return $this->hasOne(LoginWithTwitter::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonMap3>
     */
    public function getMaps(): ActiveQuery
    {
        return $this->hasMany(SalmonMap3::class, ['id' => 'map_id'])->viaTable('salmon3_user_stats_golden_egg', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<PasskeyChallenge>
     */
    public function getPasskeyChallenges(): ActiveQuery
    {
        return $this->hasMany(PasskeyChallenge::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Region>
     */
    public function getRegion(): ActiveQuery
    {
        return $this->hasOne(Region::class, ['id' => 'region_id']);
    }

    /**
     * @return ActiveQuery<TricolorRole3>
     */
    public function getRoles(): ActiveQuery
    {
        return $this->hasMany(TricolorRole3::class, ['id' => 'role_id'])->viaTable('user_badge3_tricolor', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRules(): ActiveQuery
    {
        return $this->hasMany(Rule3::class, ['id' => 'rule_id'])->viaTable('user_badge3_rule', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRules0(): ActiveQuery
    {
        return $this->hasMany(Rule3::class, ['id' => 'rule_id'])->viaTable('user_stat3_x_match', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon2s(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3PlayedWith>
     */
    public function getSalmon3PlayedWiths(): ActiveQuery
    {
        return $this->hasMany(Salmon3PlayedWith::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsEvent>
     */
    public function getSalmon3UserStatsEvents(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsEvent::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsGoldenEggIndividualHistogram>
     */
    public function getSalmon3UserStatsGoldenEggIndividualHistograms(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsGoldenEggIndividualHistogram::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsGoldenEggTeamHistogram>
     */
    public function getSalmon3UserStatsGoldenEggTeamHistograms(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsGoldenEggTeamHistogram::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsGoldenEgg>
     */
    public function getSalmon3UserStatsGoldenEggs(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsGoldenEgg::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsPlayedWith>
     */
    public function getSalmon3UserStatsPlayedWiths(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsPlayedWith::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsSpecial>
     */
    public function getSalmon3UserStatsSpecials(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsSpecial::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsWeapon>
     */
    public function getSalmon3UserStatsWeapons(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsWeapon::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonExportJson3>
     */
    public function getSalmonExportJson3(): ActiveQuery
    {
        return $this->hasOne(SalmonExportJson3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonStats2>
     */
    public function getSalmonStats2s(): ActiveQuery
    {
        return $this->hasMany(SalmonStats2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedules(): ActiveQuery
    {
        return $this->hasMany(SalmonSchedule3::class, ['id' => 'schedule_id'])->viaTable('user_stat_bigrun3', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedules0(): ActiveQuery
    {
        return $this->hasMany(SalmonSchedule3::class, ['id' => 'schedule_id'])->viaTable('user_stat_eggstra_work3', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Slack>
     */
    public function getSlacks(): ActiveQuery
    {
        return $this->hasMany(Slack::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecials(): ActiveQuery
    {
        return $this->hasMany(Special3::class, ['id' => 'special_id'])->viaTable('salmon3_user_stats_special', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecials0(): ActiveQuery
    {
        return $this->hasMany(Special3::class, ['id' => 'special_id'])->viaTable('user_badge3_special', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Splatnet2UserMap>
     */
    public function getSplatnet2UserMaps(): ActiveQuery
    {
        return $this->hasMany(Splatnet2UserMap::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonMap3>
     */
    public function getStages(): ActiveQuery
    {
        return $this->hasMany(SalmonMap3::class, ['id' => 'stage_id'])->viaTable('user_badge3_eggsecutive_reached', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserAuthKey>
     */
    public function getUserAuthKeys(): ActiveQuery
    {
        return $this->hasMany(UserAuthKey::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Adjust>
     */
    public function getUserBadge3Adjust(): ActiveQuery
    {
        return $this->hasOne(UserBadge3Adjust::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3BossSalmonid>
     */
    public function getUserBadge3BossSalmons(): ActiveQuery
    {
        return $this->hasMany(UserBadge3BossSalmonid::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3EggsecutiveReached>
     */
    public function getUserBadge3EggsecutiveReacheds(): ActiveQuery
    {
        return $this->hasMany(UserBadge3EggsecutiveReached::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3KingSalmonid>
     */
    public function getUserBadge3KingSalmons(): ActiveQuery
    {
        return $this->hasMany(UserBadge3KingSalmonid::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Rule>
     */
    public function getUserBadge3Rules(): ActiveQuery
    {
        return $this->hasMany(UserBadge3Rule::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3SeriesWin>
     */
    public function getUserBadge3SeriesWins(): ActiveQuery
    {
        return $this->hasMany(UserBadge3SeriesWin::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Special>
     */
    public function getUserBadge3Specials(): ActiveQuery
    {
        return $this->hasMany(UserBadge3Special::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Tricolor>
     */
    public function getUserBadge3Tricolors(): ActiveQuery
    {
        return $this->hasMany(UserBadge3Tricolor::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserExportJson3>
     */
    public function getUserExportJson3(): ActiveQuery
    {
        return $this->hasOne(UserExportJson3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserIcon>
     */
    public function getUserIcon(): ActiveQuery
    {
        return $this->hasOne(UserIcon::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getUserLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserPasskeyUser>
     */
    public function getUserPasskeyUser(): ActiveQuery
    {
        return $this->hasOne(UserPasskeyUser::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserPasswordRecoveryKey>
     */
    public function getUserPasswordRecoveryKeys(): ActiveQuery
    {
        return $this->hasMany(UserPasswordRecoveryKey::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat>
     */
    public function getUserStat(): ActiveQuery
    {
        return $this->hasOne(UserStat::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat2>
     */
    public function getUserStat2(): ActiveQuery
    {
        return $this->hasOne(UserStat2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat3XMatch>
     */
    public function getUserStat3XMatches(): ActiveQuery
    {
        return $this->hasMany(UserStat3XMatch::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat3>
     */
    public function getUserStat3s(): ActiveQuery
    {
        return $this->hasMany(UserStat3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStatBigrun3>
     */
    public function getUserStatBigrun3s(): ActiveQuery
    {
        return $this->hasMany(UserStatBigrun3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStatEggstraWork3>
     */
    public function getUserStatEggstraWork3s(): ActiveQuery
    {
        return $this->hasMany(UserStatEggstraWork3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStatSalmon3>
     */
    public function getUserStatSalmon3(): ActiveQuery
    {
        return $this->hasOne(UserStatSalmon3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserWeapon2>
     */
    public function getUserWeapon2s(): ActiveQuery
    {
        return $this->hasMany(UserWeapon2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserWeapon3>
     */
    public function getUserWeapon3s(): ActiveQuery
    {
        return $this->hasMany(UserWeapon3::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserWeapon>
     */
    public function getUserWeapons(): ActiveQuery
    {
        return $this->hasMany(UserWeapon::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWeapon3>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(SalmonWeapon3::class, ['id' => 'weapon_id'])->viaTable('salmon3_user_stats_weapon', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapons0(): ActiveQuery
    {
        return $this->hasMany(Weapon::class, ['id' => 'weapon_id'])->viaTable('user_weapon', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapons1(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['id' => 'weapon_id'])->viaTable('user_weapon2', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapons2(): ActiveQuery
    {
        return $this->hasMany(Weapon3::class, ['id' => 'weapon_id'])->viaTable('user_weapon3', ['user_id' => 'id']);
    }
}
