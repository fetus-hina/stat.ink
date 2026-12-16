<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Throwable;
use Yii;
use app\components\behaviors\RemoteAddrBehavior;
use app\components\behaviors\RemotePortBehavior;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\Now;
use app\components\jobs\UserStatsJob;
use app\models\query\Battle2Query;
use jp3cki\uuid\Uuid;
use yii\base\Event;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\AfterSaveEvent;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\JsExpression;

use function array_any;
use function array_filter;
use function array_key_exists;
use function array_map;
use function array_unique;
use function count;
use function filter_var;
use function floatval;
use function hash;
use function implode;
use function in_array;
use function is_array;
use function is_int;
use function is_object;
use function is_scalar;
use function is_string;
use function ksort;
use function preg_match;
use function round;
use function sort;
use function sprintf;
use function str_replace;
use function strcmp;
use function strtolower;
use function substr;
use function trim;
use function uasort;
use function ucwords;
use function usort;
use function version_compare;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;
use const SORT_STRING;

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
 * @property numeric-string|null $kill_ratio
 * @property numeric-string|null $kill_rate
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
 * @property-read array<string, mixed>|string|null $ua_variables
 * @property-write array<string, mixed>|string|null $ua_variables
 * @property string|null $ua_custom
 * @property int|null $agent_game_version_id
 * @property string|null $agent_game_version_date
 * @property int|null $agent_id
 * @property bool $is_automated
 * @property bool $use_for_entire
 * @property string|null $remote_addr
 * @property int|null $remote_port
 * @property string|null $start_at
 * @property string|null $end_at
 * @property string $created_at
 * @property string $updated_at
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
 * @property Battle2Splatnet $battle2Splatnet
 * @property BattleDeathReason2[] $battleDeathReason2s
 * @property BattleEvents2 $battleEvents2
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
 *
 * @property-read BattleImage2|null $battleImageGear
 * @property-read BattleImage2|null $battleImageJudge
 * @property-read BattleImage2|null $battleImageResult
 * @property-read BattleDeathReason2[] $battleDeathReasons
 * @property-read BattlePlayer2[] $battlePlayers
 * @property-read BattlePlayer2[] $battlePlayersPure
 * @property-read BattleEvents2|null $events
 * @property-read Freshness2|null $freshnessModel
 * @property-read int|null $inked
 * @property-read Battle2Splatnet|null $splatnetJson
 * @property-read int|null $elapsedTime
 * @property-read int|null $assist
 * @property-read array<string, mixed> $extraData
 * @property-read bool $isGachi
 * @property-read bool $isNawabari
 * @property-read string|null $privateRoomId
 * @property-read bool $isMeaningful
 * @property-read static|null $nextBattle
 * @property-read static|null $previousBattle
 * @property-read string|null $hisTeamIcon
 * @property-read BattlePlayer2[] $hisTeamPlayers
 * @property-read string|null $myTeamIcon
 * @property-read BattlePlayer2[] $myTeamPlayers
 */
final class Battle2 extends ActiveRecord
{
    protected const string CLIENT_UUID_NAMESPACE = '15de9082-1c7b-11e7-8f94-001b21a098c2';

    public int|string|null $freshness_id = null;

    /**
     * @var array{key: string, value: array<string, Ability2Info>|null}|null
     */
    private ?array $gearAbilitySummary = null;

    public static function getRoughCount(): ?int
    {
        try {
            $count = filter_var(
                new Query()
                    ->select('[[last_value]]')
                    ->from('{{battle2_id_seq}}')
                    ->scalar(),
                FILTER_VALIDATE_INT,
            );
            if (is_int($count)) {
                return $count;
            }
        } catch (Throwable $e) {
        }

        return null;
    }

    #[Override]
    public static function find(): Battle2Query
    {
        return new Battle2Query(static::class);
    }

    #[Override]
    public function init(): void
    {
        parent::init();
        foreach ($this->events() as $event => $handler) {
            $this->on($event, $handler);
        }
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            RemoteAddrBehavior::class,
            RemotePortBehavior::class,
            [
                // end_at の自動登録
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'end_at',
                ],
                'value' => static function (Event $event): mixed {
                    // Read it as mixed: it is a Now expression already when the insert is tried again
                    $value = self::senderOf($event)->getAttribute('end_at');
                    return match (true) {
                        is_string($value) => TypeHelper::nonEmptyStringOrNull($value) ?? new Now(),
                        $value === null => new Now(),
                        default => $value,
                    };
                },
            ],
            [
                // client_uuid の格納形式を作成する
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_VALIDATE => 'client_uuid',
                ],
                'value' => static fn (Event $event): string => static::createClientUuid(
                    self::senderOf($event)->client_uuid,
                ),
            ],
            [
                // kill ratio
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'kill_ratio',
                    ActiveRecord::EVENT_BEFORE_UPDATE => 'kill_ratio',
                ],
                'value' => static function (Event $event): ?float {
                    $battle = self::senderOf($event);
                    $kill = TypeHelper::intOrNull($battle->kill);
                    $death = TypeHelper::intOrNull($battle->death);
                    if ($kill === null || $death === null) {
                        return null;
                    }
                    $ratio = KillRatio::fromCounts($kill, $death);
                    return $ratio === null ? null : round($ratio, 2);
                },
            ],
            [
                // kill rate
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'kill_rate',
                    ActiveRecord::EVENT_BEFORE_UPDATE => 'kill_rate',
                ],
                'value' => static function (Event $event): int|float|null {
                    $battle = self::senderOf($event);
                    $kill = TypeHelper::intOrNull($battle->kill);
                    $death = TypeHelper::intOrNull($battle->death);
                    if ($kill === null || $death === null) {
                        return null;
                    }
                    return $kill === 0 && $death === 0 ? null : ($kill * 100 / ($kill + $death));
                },
            ],
            [
                // splatoon version
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'version_id',
                ],
                'value' => static function (Event $event): ?int {
                    $battle = self::senderOf($event);
                    if ($battle->version_id !== null) {
                        return TypeHelper::int($battle->version_id);
                    }
                    $time = (static function () use ($battle): ?DateTimeImmutable {
                        // Read them as mixed: they may be a Now expression before insert
                        foreach (['end_at', 'created_at'] as $attr) {
                            $value = $battle->getAttribute($attr);
                            $time = is_string($value) ? DateTimeHelper::parse($value) : null;
                            if ($time !== null) {
                                return $time;
                            }
                        }
                        return null;
                    })();
                    $version = SplatoonVersion2::findCurrentVersion($time);
                    return $version !== null ? $version->id : null;
                },
            ],
            [
                // Period の設定
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_VALIDATE => [ 'period' ],
                ],
                'value' => static fn (Event $event): int => BattleHelper::calcPeriod2(
                    self::senderOf($event)->getVirtualStartTime()->getTimestamp(),
                ),
            ],
            [
                // 更新時に統計利用フラグを落とす
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_UPDATE => ['is_automated', 'use_for_entire'],
                ],
                'value' => static fn (): bool => false,
            ],
        ];
    }

    /**
     * @return array<string, callable>
     */
    public function events(): array
    {
        return [
            self::EVENT_AFTER_INSERT => function (): void {
                $this->adjustUserWeapon($this->weapon_id);
                $this->updateUserStats();
            },
            self::EVENT_AFTER_UPDATE => function (AfterSaveEvent $event): void {
                // The old value may be null when the weapon was not set
                if (array_key_exists('weapon_id', $event->changedAttributes)) {
                    $this->adjustUserWeapon([
                        TypeHelper::intOrNull($event->changedAttributes['weapon_id']),
                        $this->weapon_id,
                    ]);
                }
                $this->updateUserStats();
            },
            self::EVENT_BEFORE_DELETE => function (): void {
                $this->deleteRelated();
                $this->adjustUserWeapon(TypeHelper::intOrNull($this->getOldAttribute('weapon_id')), $this->id);
                $this->updateUserStats();
            },
        ];
    }

    #[Override]
    public function afterRefresh(): void
    {
        $this->gearAbilitySummary = null;
        parent::afterRefresh();
    }

    private static function senderOf(Event $event): self
    {
        return TypeHelper::instanceOf($event->sender, self::class);
    }

    public static function createClientUuid(mixed $value): string
    {
        if (!is_scalar($value)) {
            return Uuid::v4()->formatAsString();
        }
        $value = trim((string)$value);
        if ($value === '') {
            return Uuid::v4()->formatAsString();
        }
        if (
            preg_match(
                '/^\{?[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\}?$/i',
                $value,
            ) === 1
        ) {
            return strtolower(trim($value, '{}'));
        }
        return Uuid::v5(static::CLIENT_UUID_NAMESPACE, $value)->formatAsString();
    }

    #[Override]
    public static function tableName(): string
    {
        return 'battle2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id'], 'required'],
            [['user_id', 'lobby_id', 'mode_id', 'rule_id', 'map_id', 'weapon_id', 'level', 'level_after'], 'integer'],
            [['rank_id', 'rank_exp', 'rank_after_id', 'rank_after_exp', 'rank_in_team', 'kill', 'death'], 'integer'],
            [['max_kill_combo', 'max_kill_streak', 'my_point', 'my_team_point', 'his_team_point'], 'integer'],
            [['my_team_count', 'his_team_count', 'cash', 'cash_after', 'period', 'version_id', 'bonus_id'], 'integer'],
            [['env_id', 'agent_game_version_id', 'agent_id', 'remote_port', 'star_rank'], 'integer'],
            [['kill_or_assist', 'special', 'gender_id', 'fest_title_id', 'fest_title_after_id'], 'integer'],
            [['my_team_fest_theme_id', 'his_team_fest_theme_id', 'species_id', 'special_battle_id'], 'integer'],
            [['my_team_nickname_id', 'his_team_nickname_id'], 'integer'],
            [['rank_exp', 'rank_after_exp'], 'integer', 'min' => 0, 'max' => 50],
            [['fest_exp', 'fest_exp_after'], 'integer', 'min' => 0, 'max' => 999],
            [['splatnet_number'], 'integer', 'min' => 1],
            [['my_team_id', 'his_team_id'], 'string', 'max' => 16],
            [['is_win', 'is_knockout', 'is_automated', 'use_for_entire'], 'boolean'],
            [['has_disconnect'], 'boolean'],
            [['kill_ratio', 'kill_rate', 'my_team_percent', 'his_team_percent'], 'number'],
            [['my_team_color_hue', 'his_team_color_hue', 'note', 'private_note', 'link_url'], 'string'],
            [['ua_variables', 'ua_custom', 'remote_addr'], 'string'],
            [['start_at', 'end_at', 'created_at', 'updated_at'], 'safe'],
            [['my_team_color_rgb', 'his_team_color_rgb'], 'string', 'max' => 6],
            [['agent_game_version_date'], 'string', 'max' => 32],
            [['estimate_gachi_power', 'my_team_estimate_league_point', 'his_team_estimate_league_point'], 'integer',
                'min' => 0,
            ],
            [['league_point'], 'number', 'min' => 0],
            [['fest_power'], 'number', 'min' => 0],
            [['my_team_estimate_fest_power', 'his_team_estimate_fest_power'], 'integer', 'min' => 0],
            [['x_power', 'x_power_after'], 'number', 'min' => 0],
            [['estimate_x_power'], 'integer', 'min' => 0],
            [['clout', 'total_clout', 'total_clout_after'], 'integer', 'min' => 0],
            [['my_team_win_streak', 'his_team_win_streak'], 'integer', 'min' => 0],
            [['synergy_bonus'], 'number', 'min' => 1.0, 'max' => 9.9],
            [['freshness'], 'number', 'min' => 0.0, 'max' => 99.9],
            [['client_uuid'], 'string'],
            [['client_uuid'], 'match',
                'pattern' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            ],
            [['agent_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Agent::class,
                'targetAttribute' => ['agent_id' => 'id'],
            ],
            [['env_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Environment::class,
                'targetAttribute' => ['env_id' => 'id'],
            ],
            [['lobby_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Lobby2::class,
                'targetAttribute' => ['lobby_id' => 'id'],
            ],
            [['map_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Map2::class,
                'targetAttribute' => ['map_id' => 'id'],
            ],
            [['mode_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Mode2::class,
                'targetAttribute' => ['mode_id' => 'id'],
            ],
            [['rank_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rank2::class,
                'targetAttribute' => ['rank_id' => 'id'],
            ],
            [['rank_after_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rank2::class,
                'targetAttribute' => ['rank_after_id' => 'id'],
            ],
            [['rule_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rule2::class,
                'targetAttribute' => ['rule_id' => 'id'],
            ],
            [['version_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersion2::class,
                'targetAttribute' => ['version_id' => 'id'],
            ],
            [['agent_game_version_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersion2::class,
                'targetAttribute' => ['agent_game_version_id' => 'id'],
            ],
            [['bonus_id'], 'exist', 'skipOnError' => true,
                'targetClass' => TurfwarWinBonus2::class,
                'targetAttribute' => ['bonus_id' => 'id'],
            ],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
            [['weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon2::class,
                'targetAttribute' => ['weapon_id' => 'id'],
            ],
            [['species_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Species2::class,
                'targetAttribute' => ['species_id' => 'id'],
            ],
            [['gender_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Gender::class,
                'targetAttribute' => ['gender_id' => 'id'],
            ],
            [['fest_title_id', 'fest_title_after_id'], 'exist', 'skipOnError' => true,
                'targetClass' => FestTitle::class,
                'targetAttribute' => 'id',
            ],
            [['my_team_fest_theme_id', 'his_team_fest_theme_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Splatfest2Theme::class,
                'targetAttribute' => 'id',
            ],
            [['special_battle_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SpecialBattle2::class,
                'targetAttribute' => 'id',
            ],
            [['my_team_nickname_id', 'his_team_nickname_id'], 'exist', 'skipOnError' => true,
                'targetClass' => TeamNickname2::class,
                'targetAttribute' => 'id',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'lobby_id' => 'Lobby ID',
            'mode_id' => 'Mode ID',
            'rule_id' => 'Rule ID',
            'map_id' => Yii::t('app', 'Stage'),
            'weapon_id' => Yii::t('app', 'Weapon'),
            'is_win' => 'Is Win',
            'is_knockout' => 'Is Knockout',
            'level' => Yii::t('app', 'Level'),
            'level_after' => Yii::t('app-battle', 'Level (after the battle)'),
            'star_rank' => 'Star Rank',
            'rank_id' => Yii::t('app', 'Rank'),
            'rank_exp' => 'Rank Exp',
            'rank_after_id' => Yii::t('app-battle', 'Rank (after the battle)'),
            'rank_after_exp' => 'Rank Exp After',
            'rank_in_team' => Yii::t('app-battle', 'Rank in Team'),
            'kill' => Yii::t('app-results', 'Kills'),
            'death' => Yii::t('app-results', 'Deaths'),
            'kill_or_assist' => 'Kill or Assist',
            'special' => Yii::t('app-results', 'Specials'),
            'kill_ratio' => Yii::t('app-results', 'Kill Ratio'),
            'kill_rate' => Yii::t('app-results', 'Kill Rate'),
            'max_kill_combo' => Yii::t('app-battle', 'Max Kill Combo'),
            'max_kill_streak' => Yii::t('app-battle', 'Max Kill Streak'),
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
            'note' => Yii::t('app', 'Note'),
            'private_note' => Yii::t('app', 'Note (private)'),
            'link_url' => Yii::t('app', 'URL related to this battle'),
            'period' => 'Period',
            'version_id' => 'Version ID',
            'bonus_id' => 'Bonus ID',
            'env_id' => 'Env ID',
            'client_uuid' => 'Client Uuid',
            'ua_variables' => Yii::t('app', 'Extra Data'),
            'ua_custom' => 'Ua Custom',
            'agent_game_version_id' => 'Agent Game Version ID',
            'agent_game_version_date' => 'Agent Game Version Date',
            'agent_id' => 'Agent ID',
            'is_automated' => 'Is Automated',
            'use_for_entire' => 'Use For Entire',
            'species_id' => Yii::t('app', 'Species'),
            'gender_id' => 'Gender',
            'fest_title_id' => Yii::t('app-battle', 'Splatfest Title'),
            'fest_exp' => 'Fest Exp',
            'fest_title_after_id' => 'Fest Title (After the battle)',
            'fest_exp_after' => 'Fest Exp (After the battle)',
            'fest_power' => Yii::t('app', 'Splatfest Power'),
            'my_team_estimate_fest_power' => Yii::t('app', 'My team\'s splatfest power'),
            'his_team_estimate_fest_power' => Yii::t('app', 'Their team\'s splatfest power'),
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'start_at' => Yii::t('app-battle', 'Battle Start'),
            'end_at' => Yii::t('app-battle', 'Battle End'),
            'created_at' => Yii::t('app', 'Data Sent'),
            'updated_at' => 'Updated At',
            'estimate_gachi_power' => Yii::t('app', 'Power Level'),
            'league_point' => Yii::t('app', 'League Power'),
            'my_team_estimate_league_point' => Yii::t('app-battle', 'My team\'s league power'),
            'his_team_estimate_league_point' => Yii::t('app-battle', 'Their team\'s league power'),
            'x_power' => Yii::t('app', 'X Power'),
            'x_power_after' => Yii::t('app-battle', 'X Power (After the battle)'),
            'estimate_x_power' => Yii::t('app', 'Estimated X Power'),
            'special_battle_id' => Yii::t('app-battle', 'Special Battle'),
            'my_team_nickname_id' => Yii::t('app-battle', 'My team\'s nickname'),
            'his_team_nickname_id' => Yii::t('app-battle', 'Their team\'s nickname'),
            'clout' => Yii::t('app-battle', 'Clout'),
            'total_clout' => Yii::t('app-battle', 'Total Clout'),
            'total_clout_after' => Yii::t('app-battle', 'Total Clout (After the battle)'),
            'my_team_win_streak' => Yii::t('app-battle', 'Win streak (Good guys)'),
            'his_team_win_streak' => Yii::t('app-battle', 'Win streak (Bad guys)'),
            'synergy_bonus' => Yii::t('app-battle', 'Synergy Bonus'),
            'freshness' => Yii::t('app-battle', 'Freshness'),
            'freshness_id' => Yii::t('app-battle', 'Freshness'),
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
     * @return ActiveQuery<BattleDeathReason2>
     */
    public function getBattleDeathReasons(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason2::class, ['battle_id' => 'id'])
            ->orderBy([
                'battle_id' => SORT_ASC,
                'reason_id' => SORT_ASC,
            ]);
    }

    /**
     * @return ActiveQuery<BattleImage2>
     */
    public function getBattleImageJudge(): ActiveQuery
    {
        return $this->hasOne(BattleImage2::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_JUDGE]);
    }

    /**
     * @return ActiveQuery<BattleImage2>
     */
    public function getBattleImageResult(): ActiveQuery
    {
        return $this->hasOne(BattleImage2::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_RESULT]);
    }

    /**
     * @return ActiveQuery<BattleImage2>
     */
    public function getBattleImageGear(): ActiveQuery
    {
        return $this->hasOne(BattleImage2::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_GEAR]);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayers(): ActiveQuery
    {
        $query = $this->hasMany(BattlePlayer2::class, ['battle_id' => 'id'])
            ->with(['species', 'weapon', 'weapon.type', 'weapon.subweapon', 'weapon.special'])
            ->orderBy('id');
        if (($this->rule->key ?? '') === 'nawabari') {
            $query->orderBy('[[point]] DESC NULLS LAST, [[id]] ASC');
        }
        return $query;
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayersPure(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getMyTeamPlayers(): ActiveQuery
    {
        return $this->getBattlePlayers()
            ->andWhere(['{{battle_player2}}.[[is_my_team]]' => true]);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getHisTeamPlayers(): ActiveQuery
    {
        return $this->getBattlePlayers()
            ->andWhere(['{{battle_player2}}.[[is_my_team]]' => false]);
    }

    /**
     * @return ActiveQuery<Environment>
     */
    public function getEnv(): ActiveQuery
    {
        return $this->hasOne(Environment::class, ['id' => 'env_id']);
    }

    /**
     * @return ActiveQuery<BattleEvents2>
     */
    public function getEvents(): ActiveQuery
    {
        return $this->hasOne(BattleEvents2::class, ['id' => 'id']);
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
     * @return ActiveQuery<Rule2>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion2::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getAgentGameVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion2::class, ['id' => 'agent_game_version_id']);
    }

    /**
     * @return ActiveQuery<TurfwarWinBonus2>
     */
    public function getBonus(): ActiveQuery
    {
        return $this->hasOne(TurfwarWinBonus2::class, ['id' => 'bonus_id']);
    }

    /**
     * @return ActiveQuery<Battle2Splatnet>
     */
    public function getSplatnetJson(): ActiveQuery
    {
        return $this->hasOne(Battle2Splatnet::class, ['id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    /**
     * @return ActiveQuery<Species2>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species2::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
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
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getHeadgear(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'headgear_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getClothing(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'clothing_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getShoes(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'shoes_id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Theme>
     */
    public function getMyTeamFestTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest2Theme::class, ['id' => 'my_team_fest_theme_id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Theme>
     */
    public function getHisTeamFestTheme(): ActiveQuery
    {
        return $this->hasOne(Splatfest2Theme::class, ['id' => 'his_team_fest_theme_id']);
    }

    /**
     * @return ActiveQuery<SpecialBattle2>
     */
    public function getSpecialBattle(): ActiveQuery
    {
        return $this->hasOne(SpecialBattle2::class, ['id' => 'special_battle_id']);
    }

    /**
     * @return ActiveQuery<TeamNickname2>
     */
    public function getMyTeamNickname(): ActiveQuery
    {
        return $this->hasOne(TeamNickname2::class, ['id' => 'my_team_nickname_id']);
    }

    /**
     * @return ActiveQuery<TeamNickname2>
     */
    public function getHisTeamNickname(): ActiveQuery
    {
        return $this->hasOne(TeamNickname2::class, ['id' => 'his_team_nickname_id']);
    }

    /**
     * Call $query->withFreshness() to use this
     *
     * @return ActiveQuery<Freshness2>
     */
    public function getFreshnessModel(): ActiveQuery
    {
        return $this->hasOne(Freshness2::class, ['id' => 'freshness_id']);
    }

    public function getIsMeaningful(): bool
    {
        return array_any(
            [
                'rule_id', 'map_id', 'weapon_id', 'is_win', 'rank_in_team',
                'kill', 'death', 'kill_or_assist', 'special',
            ],
            fn (string $prop): bool => $this->$prop !== null && $this->$prop !== '',
        );
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getPreviousBattle(): ActiveQuery
    {
        return $this->hasOne(static::class, ['user_id' => 'user_id'])
            ->andWhere(['<', 'id', $this->id])
            ->orderBy('id DESC')
            ->limit(1);
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getNextBattle(): ActiveQuery
    {
        return $this->hasOne(static::class, ['user_id' => 'user_id'])
            ->andWhere(['>', 'id', $this->id])
            ->orderBy('id ASC')
            ->limit(1);
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraData(): array
    {
        $json = $this->ua_variables;
        if (TypeHelper::isBlank($json)) {
            return [];
        }
        try {
            return (static function () use ($json): array {
                $decoded = is_array($json) ? $json : Json::decode($json);
                if (!is_array($decoded) || $decoded === []) {
                    return [];
                }
                $ret = [];
                foreach ($decoded as $key => $value) {
                    $key = str_replace('_', ' ', (string)$key);
                    $key = ucwords($key);
                    $ret[$key] = $value;
                }
                ksort($ret, SORT_STRING);
                return $ret;
            })();
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getInked(): ?int
    {
        if ($this->is_win === null || $this->my_point === null || $this->rule === null) {
            return null;
        }
        if (!$this->is_win) {
            return $this->my_point;
        }
        if ($this->rule->key === 'nawabari') {
            return $this->my_point < 1000 ? null : $this->my_point - 1000;
        }
        return $this->my_point;
    }

    public function getElapsedTime(): ?int
    {
        if ($this->rule !== null && $this->rule->key === 'nawabari') {
            return 180;
        }
        $elapsed = DateTimeHelper::elapsedSeconds($this->start_at, $this->end_at);
        return $elapsed !== null && $elapsed >= 1 ? $elapsed : null;
    }

    public function getCreatedAt(): int
    {
        return new DateTimeImmutable($this->created_at)->getTimestamp();
    }

    public function getIsNawabari(): bool
    {
        return $this->getIsThisGameMode('regular');
    }

    public function getIsGachi(): bool
    {
        return $this->getIsThisGameMode('gachi') ||
            in_array($this->rule->key ?? null, ['area', 'yagura', 'hoko', 'asari'], true);
    }

    private function getIsThisGameMode(string $key): bool
    {
        return ($this->mode->key ?? null) === $key;
    }

    public function getVirtualStartTime(): DateTimeImmutable
    {
        if (!TypeHelper::isBlank($this->start_at)) {
            return new DateTimeImmutable($this->start_at);
        }
        if (!TypeHelper::isBlank($this->end_at)) {
            return new DateTimeImmutable($this->end_at)
                ->sub(new DateInterval('PT3M'));
        }
        // A new record has no created_at yet unless one is given: TimestampBehavior sets it when the
        // record is inserted
        return new DateTimeImmutable(TypeHelper::nonEmptyStringOrNull($this->created_at) ?? 'now')
            ->sub(new DateInterval('PT3M15S'));
    }

    public function getMyTeamIcon(string $ext = 'svg'): ?string
    {
        return static::teamIcon($this->my_team_id, $ext);
    }

    public function getHisTeamIcon(string $ext = 'svg'): ?string
    {
        return static::teamIcon($this->his_team_id, $ext);
    }

    public static function teamIcon(?string $id, string $ext = 'svg'): ?string
    {
        $id = trim((string)$id);
        if ($id === '') {
            return null;
        }
        $hash = substr(
            hash('sha256', $id, false),
            0,
            40,
        );
        return Yii::getAlias('@jdenticon') . '/' . $hash . '.' . $ext;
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

        $splatnetJson = null;
        if ($this->splatnetJson !== null && !in_array('splatnet_json', $skips, true)) {
            if (($tmp = $this->splatnetJson->json ?? null) !== null) {
                if (is_object($tmp)) {
                    $splatnetJson = $tmp;
                } elseif (ArrayHelper::isAssociative($tmp)) {
                    $splatnetJson = (object)$tmp;
                }
                unset($tmp);
            }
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
            'x_power' => $this->x_power,
            'x_power_after' => $this->x_power_after,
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
            'league_point' => $this->league_point,
            'my_team_estimate_league_point' => $this->my_team_estimate_league_point,
            'his_team_estimate_league_point' => $this->his_team_estimate_league_point,
            'my_team_point' => $this->my_team_point,
            'his_team_point' => $this->his_team_point,
            'my_team_percent' => $this->my_team_percent,
            'his_team_percent' => $this->his_team_percent,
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
            'fest_power' => $this->fest_power,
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
            'synergy_bonus' => $this->synergy_bonus === null
                ? null
                : new JsExpression(sprintf('%.1f', $this->synergy_bonus)),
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
                'variables' => !TypeHelper::isBlankOrEmptyArray($this->ua_variables)
                    ? (is_string($this->ua_variables)
                        ? Json::decode($this->ua_variables, false)
                        : $this->ua_variables
                    )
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

    /**
     * @return string[]
     */
    public function toIkaLogCsv(): array
    {
        // https://github.com/hasegaw/IkaLog/blob/b2e3f3f1315719ad42837ffdb2362680ae09a5dc/ikalog/outputs/csv.py#L130
        // t_unix, t_str, map, rule, won

        // t_str = t.strftime("%Y,%m,%d,%H,%M")
        // t_str を埋め込むときはそれぞれ別フィールドになるようにする（"" でくくって一つにしたりしない）
        $t = new DateTimeImmutable($this->end_at ?? $this->created_at)
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
        return [
            (string)$t->getTimestamp(),
            $t->format('Y'),
            $t->format('m'),
            $t->format('d'),
            $t->format('H'),
            $t->format('i'),
            $this->map !== null ? Yii::t('app-map2', $this->map->name) : '?',
            $this->rule !== null ? Yii::t('app-rule2', $this->rule->name) : '?',
            $this->is_win === true
                ? Yii::t('app-results', 'Win')
                : ($this->is_win === false
                    ? Yii::t('app-results', 'Lose')
                    : Yii::t('app', 'Unknown')
                ),
        ];
    }

    /**
     * @return list<mixed>
     */
    public function toCsvArray(): array
    {
        $t = new DateTimeImmutable($this->end_at ?? $this->created_at)
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
        $mode = (function (): string {
            if ($this->lobby !== null && $this->lobby->key === 'private') {
                return 'Private Battle';
            }
            if ($this->mode === null) {
                return '';
            }
            switch ($this->mode->key) {
                case 'private':
                    return 'Private Battle';

                case 'gachi':
                    if ($this->lobby === null) {
                        return 'Ranked Battle';
                    }
                    return match ($this->lobby->key) {
                        'squad_2' => 'League Battle (Twin)',
                        'squad_4' => 'League Battle (Quad)',
                        default => 'Ranked Battle',
                    };

                case 'fest':
                    if ($this->lobby !== null && $this->lobby->key === 'squad_4') {
                        return 'Splatfest (Team)';
                    }
                    return 'Splatfest';

                default:
                    return $this->mode->name;
            }
        })();

        return [
            $t->getTimestamp(),
            $t->format('Y/m/d H:i:s'),
            Yii::t('app-rule2', $mode),
            $this->rule !== null ? Yii::t('app-rule2', $this->rule->name) : '',
            $this->map !== null ? Yii::t('app-map2', $this->map->name) : '',
            $this->weapon !== null ? Yii::t('app-weapon2', $this->weapon->name) : '',
            $this->is_win === null ? '' : Yii::t('app-results', $this->is_win ? 'Win' : 'Lose'),
            $this->is_knockout === null
                ? ''
                : Yii::t('app-results', $this->is_knockout ? 'Knockout' : 'Time is up'),
            $this->my_team_id,
            $this->rank !== null
                ? trim(sprintf(
                    '%s %s',
                    Yii::t('app-rank2', $this->rank->name),
                    $this->rank_exp ?? '',
                ))
                : '',
            $this->rankAfter !== null
                ? trim(sprintf(
                    '%s %s',
                    Yii::t('app-rank2', $this->rankAfter->name),
                    $this->rank_after_exp ?? '',
                ))
                : '',
            $this->estimate_gachi_power,
            $this->league_point,
            $this->level,
            $this->kill,
            $this->death,
            $this->kill_or_assist,
            $this->special,
            $this->inked,
            $this->x_power,
            $this->x_power_after,
        ];
    }

    public function getPrettyMode(): ?string
    {
        $key = implode('-', [
            $this->lobby->key ?? '?',
            $this->mode->key ?? '?',
            $this->rule->key ?? '?',
        ]);

        return match ($key) {
            'standard-regular-nawabari' => Yii::t('app-rule2', 'Turf War - Regular Battle'),
            'standard-gachi-area' => Yii::t('app-rule2', 'Splat Zones - Ranked Battle'),
            'standard-gachi-yagura' => Yii::t('app-rule2', 'Tower Control - Ranked Battle'),
            'standard-gachi-hoko' => Yii::t('app-rule2', 'Rainmaker - Ranked Battle'),
            'standard-gachi-asari' => Yii::t('app-rule2', 'Clam Blitz - Ranked Battle'),
            'squad_2-gachi-area' => Yii::t('app-rule2', 'Splat Zones - League Battle (Twin)'),
            'squad_2-gachi-yagura' => Yii::t('app-rule2', 'Tower Control - League Battle (Twin)'),
            'squad_2-gachi-hoko' => Yii::t('app-rule2', 'Rainmaker - League Battle (Twin)'),
            'squad_2-gachi-asari' => Yii::t('app-rule2', 'Clam Blitz - League Battle (Twin)'),
            'squad_4-gachi-area' => Yii::t('app-rule2', 'Splat Zones - League Battle (Quad)'),
            'squad_4-gachi-yagura' => Yii::t('app-rule2', 'Tower Control - League Battle (Quad)'),
            'squad_4-gachi-hoko' => Yii::t('app-rule2', 'Rainmaker - League Battle (Quad)'),
            'squad_4-gachi-asari' => Yii::t('app-rule2', 'Clam Blitz - League Battle (Quad)'),
            'standard-fest-nawabari' => match (true) {
                $this->version === null => Yii::t('app-rule2', 'Turf War - Splatfest (Pro/Solo)'),
                version_compare($this->version->tag, '4.0.0', '<') => Yii::t('app-rule2', 'Turf War - Splatfest (Solo)'),
                default => Yii::t('app-rule2', 'Turf War - Splatfest (Pro)'),
            },
            'fest_normal-fest-nawabari' => Yii::t('app-rule2', 'Turf War - Splatfest (Normal)'),
            'squad_4-fest-nawabari' => Yii::t('app-rule2', 'Turf War - Splatfest (Team)'),
            'private-private-nawabari' => Yii::t('app-rule2', 'Turf War - Private Battle'),
            'private-private-area' => Yii::t('app-rule2', 'Splat Zones - Private Battle'),
            'private-private-yagura' => Yii::t('app-rule2', 'Tower Control - Private Battle'),
            'private-private-hoko' => Yii::t('app-rule2', 'Rainmaker - Private Battle'),
            'private-private-asari' => Yii::t('app-rule2', 'Clam Blitz - Private Battle'),
            default => null,
        };
    }

    public function getHasDisconnectedPlayer(): bool
    {
        return (bool)$this->has_disconnect;
    }

    public function getPrivateRoomId(): ?string
    {
        return $this->getPrivateTeamId($this->battlePlayersPure);
    }

    public function getPrivateMyTeamId(): ?string
    {
        return $this->getPrivateTeamId(array_filter(
            $this->battlePlayersPure,
            static fn ($model): bool => $model->is_my_team === true,
        ));
    }

    public function getPrivateHisTeamId(): ?string
    {
        return $this->getPrivateTeamId(array_filter(
            $this->battlePlayersPure,
            static fn ($model): bool => $model->is_my_team === false,
        ));
    }

    /**
     * @param BattlePlayer2[] $players
     */
    private function getPrivateTeamId(array $players): ?string
    {
        if ($this->lobby === null || $this->lobby->key !== 'private') {
            return null;
        }

        $playerIds = array_map(
            static function ($player): ?string {
                $id = trim($player->splatnet_id ?? '');
                return preg_match('/^[0-9a-f]{16}$/u', $id) === 1
                    ? $id
                    : null;
            },
            $players,
        );
        if (
            count($playerIds) < 1 ||
            count($playerIds) > 8 ||
            in_array(null, $playerIds, true)
        ) {
            return null;
        }

        sort($playerIds);

        return hash('sha256', implode('&', $playerIds));
    }

    public function getAssist(): ?int
    {
        if ($this->kill_or_assist === null || $this->kill === null) {
            return null;
        }

        return $this->kill_or_assist - $this->kill;
    }

    /**
     * @return array<string, Ability2Info>|null
     */
    public function getGearAbilitySummary(): ?array
    {
        // Recompute when the attributes it depends on change
        $key = implode(',', [
            $this->headgear_id,
            $this->clothing_id,
            $this->shoes_id,
            $this->weapon_id,
            $this->version_id,
        ]);
        if ($this->gearAbilitySummary === null || $this->gearAbilitySummary['key'] !== $key) {
            $this->gearAbilitySummary = [
                'key' => $key,
                'value' => $this->getGearAbilitySummaryImpl(),
            ];
        }
        return $this->gearAbilitySummary['value'];
    }

    /**
     * @return array<string, Ability2Info>|null
     */
    private function getGearAbilitySummaryImpl(): ?array
    {
        $results = [];

        $addAbility = function (
            Ability2 $ability,
            bool $isPrimary,
            bool $haveDoubler,
        ) use (&$results): void {
            if ($haveDoubler && $isPrimary) {
                return;
            }

            $key = $ability->key;
            if (!isset($results[$key])) {
                $results[$key] = Yii::createObject([
                    'class' => Ability2Info::class,
                    'ability' => $ability,
                    'weapon' => $this->weapon,
                    'version' => $this->version,
                ]);
            }
            if ($isPrimary) {
                $results[$key]->primary += 1;
            } else {
                $results[$key]->secondary += ($haveDoubler ? 2 : 1);
            }
        };

        foreach ([$this->headgear, $this->clothing, $this->shoes] as $gearConf) {
            if ($gearConf === null || $gearConf->primaryAbility === null) {
                return null;
            }

            $haveDoubler = ($gearConf->primaryAbility->key === 'ability_doubler');
            $addAbility($gearConf->primaryAbility, true, $haveDoubler);
            foreach ($gearConf->secondaries as $secondary) {
                if ($secondary->ability !== null) {
                    $addAbility($secondary->ability, false, $haveDoubler);
                }
            }
        }

        // イカニンジャが設定されていれば全アイテムにフラグを立てていく
        if (isset($results['ninja_squid'])) {
            foreach ($results as $info) {
                $info->haveNinja = true;
            }
        }

        uasort($results, static function (Ability2Info $a, Ability2Info $b): int {
            // メインにしかつかないやつは後回し
            if ($a->isPrimaryOnly !== $b->isPrimaryOnly) {
                return $a->isPrimaryOnly ? 1 : -1;
            }

            return $b->get57Format() <=> $a->get57Format()
                ?: $b->primary <=> $a->primary
                ?: $b->secondary <=> $a->secondary
                ?: strcmp($a->ability->name ?? '', $b->ability->name ?? '');
        });

        return $results;
    }

    /**
     * @param int|string|array<int|string|null>|null $weaponIds
     */
    public function adjustUserWeapon(int|string|array|null $weaponIds, ?int $excludeBattle = null): void
    {
        $weaponIds = array_unique(array_filter((array)$weaponIds, static fn ($value): bool => $value > 0));
        if ($weaponIds === []) {
            return;
        }
        // $list: [weapon_id => attrs, ...]
        $query = new Query()
            ->select([
                'weapon_id',
                'battles' => 'COUNT(*)',
                'last_used_at' => 'MAX(CASE WHEN [[end_at]] IS NOT NULL THEN [[end_at]] ELSE [[created_at]] END)',
            ])
            ->from('battle2')
            ->where([
                'user_id' => $this->user_id,
                'weapon_id' => $weaponIds,
            ])
            ->groupBy('weapon_id');
        if ($excludeBattle !== null) {
            $query->andWhere(['<>', 'id', $excludeBattle]);
        }
        $list = [];
        foreach ($query->all() as $row) {
            $row = TypeHelper::array($row);
            $list[TypeHelper::int($row['weapon_id'])] = [
                'battles' => TypeHelper::int($row['battles']),
                'last_used_at' => TypeHelper::string($row['last_used_at']),
            ];
        }
        foreach ($weaponIds as $weapon_id) {
            if (isset($list[$weapon_id])) {
                if (($model = UserWeapon2::findOne(['user_id' => $this->user_id, 'weapon_id' => $weapon_id])) === null) {
                    $model = Yii::createObject([
                        'class' => UserWeapon2::class,
                        'user_id' => $this->user_id,
                        'weapon_id' => $weapon_id,
                    ]);
                }
                $model->battles = $list[$weapon_id]['battles'];
                $model->last_used_at = $list[$weapon_id]['last_used_at'];
                $model->save();
            } else {
                if (($model = UserWeapon2::findOne(['user_id' => $this->user_id, 'weapon_id' => $weapon_id])) !== null) {
                    $model->delete();
                }
            }
        }
    }

    public function updateUserStats(): void
    {
        Yii::$app->queue
            ->priority(UserStatsJob::getJobPriority())
            ->push(new UserStatsJob([
                'version' => 2,
                'user' => $this->user_id,
            ]));
    }

    public function deleteRelated(): void
    {
        $queries = [
            $this->getBattleDeathReasons(),
            $this->getEvents(),
            $this->getSplatnetJson(),
            $this->hasMany(BattleImage2::class, ['battle_id' => 'id']),
            $this->hasMany(BattlePlayer2::class, ['battle_id' => 'id']),
        ];
        foreach ($queries as $query) {
            foreach ($query->orderBy([])->all() as $model) {
                $model->delete();
            }
        }
    }
}
