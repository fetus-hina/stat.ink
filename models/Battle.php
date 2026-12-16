<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Throwable;
use Yii;
use app\components\ability\Effect;
use app\components\ability\effect\Base as AbilityEffect;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Differ;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\components\helpers\db\Now;
use app\models\query\BattleQuery;
use stdClass;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;
use yii\db\Query;
use yii\helpers\Json;
use yii\helpers\Url;

use function array_keys;
use function array_map;
use function count;
use function filter_var;
use function in_array;
use function is_array;
use function is_int;
use function is_object;
use function is_string;
use function json_decode;
use function ksort;
use function sprintf;
use function str_replace;
use function trim;
use function ucwords;
use function usort;

use const FILTER_VALIDATE_INT;
use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SORT_STRING;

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
 * @property string|null $start_at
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
 * @property int|null $fest_title_after_id
 * @property int|null $fest_exp
 * @property int|null $fest_exp_after
 * @property int|null $my_team_color_hue
 * @property int|null $his_team_color_hue
 * @property string|null $my_team_color_rgb
 * @property string|null $his_team_color_rgb
 * @property int|null $my_point
 * @property int|null $my_team_final_point
 * @property int|null $his_team_final_point
 * @property numeric-string|null $my_team_final_percent
 * @property numeric-string|null $his_team_final_percent
 * @property bool|null $is_knock_out
 * @property int|null $my_team_count
 * @property int|null $his_team_count
 * @property int $period
 * @property string|null $ua_custom
 * @property-read array<string, mixed>|string|null $ua_variables
 * @property-write array<string, mixed>|string|null $ua_variables
 * @property int|null $env_id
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
 * @property int|null $agent_game_version_id
 * @property string|null $agent_game_version_date
 * @property int|null $max_kill_combo
 * @property int|null $max_kill_streak
 * @property bool $use_for_entire
 * @property int|null $bonus_id
 *
 * @property Agent|null $agent
 * @property Environment|null $env
 * @property FestTitle|null $festTitle
 * @property FestTitle|null $festTitleAfter
 * @property GearConfiguration|null $headgear
 * @property GearConfiguration|null $clothing
 * @property GearConfiguration|null $shoes
 * @property Gender|null $gender
 * @property Lobby|null $lobby
 * @property Map|null $map
 * @property Rank|null $rank
 * @property Rank|null $rankAfter
 * @property Rule|null $rule
 * @property User $user
 * @property Weapon|null $weapon
 * @property BattleDeathReason[] $battleDeathReasons
 * @property DeathReason[] $reasons
 * @property BattleImage[] $battleImages
 * @property BattlePlayer[] $battlePlayers
 * @property SplatoonVersion|null $splatoonVersion
 * @property SplatoonVersion|null $agentGameVersion
 * @property TurfwarWinBonus|null $bonus
 *
 * @property-read BattleImage|null $battleImageGear
 * @property-read BattleImage|null $battleImageJudge
 * @property-read BattleImage|null $battleImageResult
 * @property-read BattleEvents|null $battleEvents
 * @property-read string|null $events
 * @property-read array<string, mixed> $extraData
 * @property-read AbilityEffect|null $abilityEffects
 * @property-read stdClass $gearAbilities
 * @property-read BattlePlayer[] $hisTeamPlayers
 * @property-read int|null $inked
 * @property-read bool $isGachi
 * @property-read bool $isMeaningful
 * @property-read float|int|null $kill_rate
 * @property-read BattlePlayer[] $myTeamPlayers
 * @property-read Battle|null $nextBattle
 * @property-read Battle|null $previousBattle
 * @property-read WeaponAttack|null $weaponAttack
 */
final class Battle extends ActiveRecord
{
    public bool $skipSaveHistory = false;

    #[Override]
    public static function find(): BattleQuery
    {
        $query = new BattleQuery(static::class);
        $query->orderBy('{{battle}}.[[id]] DESC');
        return $query;
    }

    public static function getRoughCount(): ?int
    {
        try {
            $count = filter_var(
                new Query()
                    ->select('[[last_value]]')
                    ->from('{{battle_id_seq}}')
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

    public static function getTotalRoughCount(): int|false
    {
        $list = [
            self::getRoughCount(...),
            Battle2::getRoughCount(...),
        ];
        $total = 0;
        foreach ($list as $callback) {
            $tmp = $callback();
            if ($tmp === null) {
                return false;
            }
            $total += $tmp;
        }
        return $total;
    }

    #[Override]
    public function __get($attr): mixed
    {
        return match ($attr) {
            'kill_rate' => $this->getKillRate(),
            default => parent::__get($attr),
        };
    }

    #[Override]
    public static function tableName(): string
    {
        return 'battle';
    }

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->on(ActiveRecord::EVENT_BEFORE_INSERT, $this->setKillRatio(...));
        $this->on(ActiveRecord::EVENT_BEFORE_UPDATE, $this->setKillRatio(...));

        $this->on(ActiveRecord::EVENT_BEFORE_VALIDATE, $this->setPeriod(...));
        $this->on(ActiveRecord::EVENT_BEFORE_VALIDATE, $this->setBonus(...));

        $this->on(ActiveRecord::EVENT_BEFORE_INSERT, $this->setSplatoonVersion(...));

        $this->on(ActiveRecord::EVENT_BEFORE_INSERT, $this->updateUserWeapon(...));
        $this->on(ActiveRecord::EVENT_BEFORE_UPDATE, $this->updateUserWeapon(...));

        $this->on(ActiveRecord::EVENT_AFTER_INSERT, $this->updateUserStat(...));
        $this->on(ActiveRecord::EVENT_AFTER_UPDATE, $this->updateUserStat(...));
        $this->on(ActiveRecord::EVENT_AFTER_DELETE, $this->updateUserStat(...));

        $this->on(ActiveRecord::EVENT_BEFORE_UPDATE, $this->saveEditHistory(...));
        $this->on(ActiveRecord::EVENT_BEFORE_DELETE, $this->saveDeleteHistory(...));
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'at', 'period'], 'required'],
            [['user_id', 'rule_id', 'map_id', 'weapon_id', 'level', 'rank_id', 'period'], 'integer'],
            [['rank_in_team', 'kill', 'death', 'agent_id', 'env_id'], 'integer'],
            [['level_after', 'rank_after_id', 'rank_exp', 'rank_exp_after', 'cash', 'cash_after'], 'integer'],
            [['lobby_id', 'gender_id', 'fest_title_id', 'my_team_color_hue', 'his_team_color_hue'], 'integer'],
            [['my_point', 'my_team_final_point', 'his_team_final_point', 'my_team_count', 'his_team_count'], 'integer'],
            [['fest_title_after_id', 'fest_exp', 'fest_exp_after'], 'integer'],
            [['headgear_id', 'clothing_id', 'shoes_id'], 'integer'],
            [['is_win', 'is_knock_out', 'is_automated'], 'boolean'],
            [['start_at', 'end_at', 'at'], 'safe'],
            [['kill_ratio', 'my_team_final_percent', 'his_team_final_percent'], 'number'],
            [['my_team_color_rgb', 'his_team_color_rgb'], 'string', 'min' => 6, 'max' => 6],
            [['ua_custom', 'ua_variables'], 'string'],
            [['link_url'], 'url'],
            [['note', 'private_note'], 'string'],
            [['my_team_power', 'his_team_power', 'fest_power'], 'integer'],
            [['version_id'], 'integer'],
            [['client_uuid', 'agent_game_version_date'], 'string', 'max' => 64],
            [['agent_game_version_id'], 'integer'],
            [['agent_game_version_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersion::class,
                'targetAttribute' => ['agent_game_version_id' => 'id'],
            ],
            [['max_kill_combo', 'max_kill_streak'], 'integer', 'min' => 0],
            [['use_for_entire'], 'boolean'],
            [['bonus_id'], 'integer'],
            [['bonus_id'], 'exist', 'skipOnError' => true,
                'targetClass' => TurfwarWinBonus::class,
                'targetAttribute' => ['bonus_id' => 'id'],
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
            'ua_custom' => 'UA Custom',
            'ua_variables' => 'UA Variables',
            'env_id' => 'Env ID',
            'fest_title_after_id' => 'Fest Title After ID',
            'fest_exp' => 'Fest Exp',
            'fest_exp_after' => 'Fest Exp After',
            'is_automated' => 'Is Automated',
            'headgear_id' => 'Headgear ID',
            'clothing_id' => 'Clothing ID',
            'shoes_id' => 'Shoes ID',
            'link_url' => 'Link URL',
            'note' => 'Note',
            'private_note' => 'Note (Private)',
            'my_team_power' => 'My Team Power',
            'his_team_power' => 'His Team Power',
            'version_id' => 'Splatoon Version ID',
            'client_uuid' => 'Client-side UUID',
            'max_kill_combo' => 'Max Kill Combo',
            'max_kill_streak' => 'Max Kill Streak',
            'use_for_entire' => 'Use for entire stats',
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
     * @return ActiveQuery<GearConfiguration>
     */
    public function getHeadgear(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'headgear_id'])
            ->with(['primaryAbility', 'secondaries.ability']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getClothing(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'clothing_id'])
            ->with(['primaryAbility', 'secondaries.ability']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getShoes(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'shoes_id'])
            ->with(['primaryAbility', 'secondaries.ability']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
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
     * @return ActiveQuery<Rule>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id']);
    }

    public function getWeaponAttack(): ?WeaponAttack
    {
        $weapon = $this->weapon;
        $version = $this->splatoonVersion;
        return $weapon !== null && $version !== null
            ? WeaponAttack::findByWeaponAndVersion($weapon, $version)
            : null;
    }

    /**
     * @return ActiveQuery<BattleDeathReason>
     */
    public function getBattleDeathReasons(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<DeathReason>
     */
    public function getReasons(): ActiveQuery
    {
        return $this
            ->hasMany(DeathReason::class, ['id' => 'reason_id'])
            ->viaTable('battle_death_reason', ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getBattlePlayers(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer::class, ['battle_id' => 'id'])
            ->with(['weapon', 'weapon.type', 'weapon.subweapon', 'weapon.special', 'rank'])
            ->orderBy('{{battle_player}}.[[id]] ASC');
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getMyTeamPlayers(): ActiveQuery
    {
        return $this->getBattlePlayers()
            ->andWhere(['{{battle_player}}.[[is_my_team]]' => true]);
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getHisTeamPlayers(): ActiveQuery
    {
        return $this->getBattlePlayers()
            ->andWhere(['{{battle_player}}.[[is_my_team]]' => false]);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImages(): ActiveQuery
    {
        return $this->hasMany(BattleImage::class, ['battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImageJudge(): ActiveQuery
    {
        return $this->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_JUDGE]);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImageResult(): ActiveQuery
    {
        return $this->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_RESULT]);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImageGear(): ActiveQuery
    {
        return $this->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_GEAR]);
    }

    /**
     * @return ActiveQuery<BattleEvents>
     */
    public function getBattleEvents(): ActiveQuery
    {
        return $this->hasOne(BattleEvents::class, ['id' => 'id']);
    }

    public function getEvents(): ?string
    {
        $model = $this->battleEvents;
        return $model !== null ? $model->events : null;
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getSplatoonVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getAgentGameVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'agent_game_version_id']);
    }

    /**
     * @return ActiveQuery<TurfwarWinBonus>
     */
    public function getBonus(): ActiveQuery
    {
        return $this->hasOne(TurfwarWinBonus::class, ['id' => 'bonus_id']);
    }

    public function getIsNawabari(): bool
    {
        return $this->getIsThisGameMode('regular');
    }

    public function getIsGachi(): bool
    {
        return $this->getIsThisGameMode('gachi');
    }

    private function getIsThisGameMode(string $key): bool
    {
        if ($this->rule !== null) {
            return $this->rule->mode->key === $key;
        }
        return false;
    }

    public function getIsMeaningful(): bool
    {
        $props = [
            'rule_id', 'map_id', 'weapon_id', 'is_win', 'rank_in_team', 'kill', 'death',
        ];
        foreach ($props as $prop) {
            if ($this->$prop !== null) {
                return true;
            }
        }
        return false;
    }

    public function getInked(): ?int
    {
        if (
            $this->my_point === null ||
                $this->is_win === null ||
                $this->bonus === null ||
                $this->rule === null ||
                $this->rule->key !== 'nawabari'
        ) {
            return null;
        }
        return $this->is_win
            ? $this->my_point - $this->bonus->bonus
            : $this->my_point;
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getPreviousBattle(): ActiveQuery
    {
        return $this->hasOne(static::class, ['user_id' => 'user_id'])
            ->andWhere(['<', '{{battle}}.[[id]]', $this->id])
            ->orderBy('{{battle}}.[[id]] DESC')
            ->limit(1);
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getNextBattle(): ActiveQuery
    {
        return $this->hasOne(static::class, ['user_id' => 'user_id'])
            ->andWhere(['>', '{{battle}}.[[id]]', $this->id])
            ->orderBy('{{battle}}.[[id]] ASC')
            ->limit(1);
    }

    public function setPeriod(): void
    {
        // 開始時間があれば開始時間から15秒(適当)引いた値を使うを使う。
        // 終了時間があれば終了時間から3分30秒(適当)引いた値を仕方ないので使う。
        // どっちもなければ登録時間から3分45秒(適当)引いた値を仕方ないので使う。
        $onSale = new DateTimeImmutable('2015-05-28 00:00:00+09:00');
        $now = DateTimeHelper::now();

        $time = $now->getTimestamp();
        $candidates = [
            [$this->start_at, 15],
            [$this->end_at, 180 + 30],
            [$this->at, 180 + 45],
        ];
        foreach ($candidates as [$value, $offset]) {
            // Read them as mixed: they may be a Now expression before insert
            $t = is_string($value) ? DateTimeHelper::parse($value) : null;
            if ($t !== null && $t >= $onSale && $t <= $now) {
                $time = $t->getTimestamp() - $offset;
                break;
            }
        }
        $this->period = BattleHelper::calcPeriod($time);
    }

    public function setBonus(): void
    {
        $this->bonus_id = null;
        if ($this->rule_id === null) {
            return;
        }
        if (($rule = Rule::findOne(['id' => $this->rule_id])) === null) {
            return;
        }
        if ($rule->key !== 'nawabari') {
            return;
        }
        if (($bonus = TurfwarWinBonus::find()->current()->one()) === null) {
            return;
        }
        $this->bonus_id = $bonus->id;
    }

    public function setKillRatio(): void
    {
        if ($this->kill === null || $this->death === null) {
            $this->kill_ratio = null;
            return;
        }
        if ((int)$this->death === 0) {
            $this->kill_ratio = (int)$this->kill === 0 ? 1.00 : KillRatio::INFINITY;
            return;
        }
        $this->kill_ratio = sprintf('%.2f', $this->kill / $this->death);
    }

    public function setSplatoonVersion(): void
    {
        if ($this->version_id !== null) {
            return;
        }
        $time = (function (): ?DateTimeImmutable {
            if (is_string($this->end_at) && trim($this->end_at) !== '') {
                return DateTimeHelper::parse($this->end_at);
            }
            if (is_string($this->at) && trim($this->at) !== '') {
                return DateTimeHelper::parse($this->at);
            }
            return null;
        })();
        $version = SplatoonVersion::findCurrentVersion($time);
        $this->version_id = $version !== null ? $version->id : null;
    }

    public function updateUserStat(): void
    {
        if (($stat = UserStat::findOne(['user_id' => $this->user_id])) === null) {
            $stat = new UserStat();
            $stat->user_id = $this->user_id;
        }
        $stat->createCurrentData();
        $stat->save();
    }

    public function updateUserWeapon(): bool
    {
        $dirty = $this->getDirtyAttributes();
        if (!isset($dirty['weapon_id'])) {
            return true;
        }
        if (!$this->getIsNewRecord()) {
            if (($oldWeaponId = $this->oldAttributes['weapon_id']) !== null) {
                $old = UserWeapon::findOne([
                    'user_id' => $this->user_id,
                    'weapon_id' => $oldWeaponId,
                ]);
                if ($old !== null) {
                    if ($old->count <= 1) {
                        if (!DeleteResult::isDeleted($old->delete())) {
                            return false;
                        }
                    } else {
                        $old->count--;
                        if (!$old->save()) {
                            return false;
                        }
                    }
                }
            }
        }
        if ($this->weapon_id !== null) {
            $new = UserWeapon::findOne([
                'user_id' => $this->user_id,
                'weapon_id' => $this->weapon_id,
            ]);
            if ($new !== null) {
                $new->count++;
            } else {
                $new = new UserWeapon();
                $new->attributes = [
                    'user_id' => $this->user_id,
                    'weapon_id' => $this->weapon_id,
                    'count' => 1,
                ];
            }
            if (!$new->save()) {
                return false;
            }
        }

        return true;
    }

    #[Override]
    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }
        foreach ($this->battleImages as $img) {
            if (!DeleteResult::isDeleted($img->delete())) {
                return false;
            }
        }
        BattleDeathReason::deleteAll([
            'battle_id' => $this->id,
        ]);
        BattlePlayer::deleteAll([
            'battle_id' => $this->id,
        ]);
        if ($this->weapon_id !== null) {
            $userWeapon = UserWeapon::findOne([
                'user_id' => $this->user_id,
                'weapon_id' => $this->weapon_id,
            ]);
            if ($userWeapon !== null) {
                if ($userWeapon->count <= 1) {
                    if (!DeleteResult::isDeleted($userWeapon->delete())) {
                        return false;
                    }
                } else {
                    $userWeapon->count--;
                    if (!$userWeapon->save()) {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    /**
     * @param string[] $skips
     * @return array<string, mixed>
     */
    public function toJsonArray(array $skips = []): array
    {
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
            'players' => in_array('players', $skips, true) || count($this->battlePlayers) === 0
                ? null
                : array_map(
                    static fn ($model): array => $model->toJsonArray(),
                    $this->battlePlayers,
                ),
            'events' => $events,
            'agent' => [
                'name' => $this->agent !== null ? $this->agent->name : null,
                'version' => $this->agent !== null ? $this->agent->version : null,
                'game_version' => $this->agentGameVersion->name ?? null,
                'game_version_date' => $this->agent_game_version_date,
                'custom' => $this->ua_custom,
                'variables' => !TypeHelper::isBlankOrEmptyArray($this->ua_variables)
                    ? (is_string($this->ua_variables)
                        ? json_decode($this->ua_variables, false)
                        : $this->ua_variables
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
     * @return string[]
     */
    public function toIkaLogCsv(): array
    {
        // https://github.com/hasegaw/IkaLog/blob/b2e3f3f1315719ad42837ffdb2362680ae09a5dc/ikalog/outputs/csv.py#L130
        // t_unix, t_str, map, rule, won

        // t_str = t.strftime("%Y,%m,%d,%H,%M")
        // t_str を埋め込むときはそれぞれ別フィールドになるようにする（"" でくくって一つにしたりしない）
        $t = new DateTimeImmutable($this->end_at ?? $this->at)
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
        return [
            (string)$t->getTimestamp(),
            $t->format('Y'),
            $t->format('m'),
            $t->format('d'),
            $t->format('H'),
            $t->format('i'),
            $this->map !== null ? Yii::t('app-map', $this->map->name) : '?',
            $this->rule !== null ? Yii::t('app-rule', $this->rule->name) : '?',
            $this->is_win === true
                ? '勝ち'
                : ($this->is_win === false ? '負け' : '不明'),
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

        if ($this->battlePlayers !== []) {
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
                $this->battlePlayers,
            );
        }
        return $ret;
    }

    /**
     * @return array<string, string|null>
     */
    public function getDeathReasonNamesFromEvents(): array
    {
        try {
            if ($this->events === null || $this->events === '') {
                return [];
            }
            $events = Json::decode($this->events, false);
            if (!is_array($events) || $events === []) {
                return [];
            }

            // ["key" => null] のデータを一回構築する
            // 後でこの key を取得して理由名取得に回す
            $ret = [];
            foreach ($events as $event) {
                if (is_array($event)) {
                    $event = (object)$event;
                }
                if (
                    is_object($event) &&
                    isset($event->type) &&
                    $event->type === 'dead' &&
                    isset($event->reason) &&
                    is_string($event->reason)
                ) {
                    $ret[$event->reason] = null;
                }
            }
            if ($ret === []) {
                return [];
            }

            // null だった理由名を埋める
            $reasons = DeathReason::find()
                ->andWhere(['key' => array_keys($ret)])
                ->all();
            foreach ($reasons as $reason) {
                $ret[$reason->key] = $reason->getTranslatedName();
            }
            return $ret;
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getGearAbilities(): stdClass
    {
        $gears = [
            $this->headgear,
            $this->clothing,
            $this->shoes,
        ];

        $init = static fn (Ability $ability): stdClass => (object)[
            'name' => Yii::t('app-ability', $ability->name),
            'count' => (object)[
                'main' => 0,
                'sub' => 0,
            ],
        ];

        $ret = [];
        foreach ($gears as $gear) {
            if ($gear === null) {
                continue;
            }
            if ($gear->primaryAbility !== null) {
                if (($key = $gear->primaryAbility->key) !== '') {
                    if (!isset($ret[$key])) {
                        $ret[$key] = $init($gear->primaryAbility);
                    }
                    ++$ret[$key]->count->main;
                }
            }
            if ($gear->secondaries !== []) {
                foreach ($gear->secondaries as $secondary) {
                    if ($secondary->ability !== null) {
                        if (($key = $secondary->ability->key) !== '') {
                            if (!isset($ret[$key])) {
                                $ret[$key] = $init($secondary->ability);
                            }
                            ++$ret[$key]->count->sub;
                        }
                    }
                }
            }
        }

        return (object)$ret;
    }

    public function getHasAbilities(): bool
    {
        return $this->headgear !== null && $this->clothing !== null && $this->shoes !== null;
    }

    public function getAbilityEffects(): ?AbilityEffect
    {
        if (!$this->getHasAbilities()) {
            return null;
        }
        return Effect::factory($this);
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

        return (static function () use ($json): array {
            $decoded = is_array($json) ? $json : json_decode($json, true);
            if (!is_array($decoded)) {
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
    }

    public function getKillRate(): int|float|null
    {
        if ($this->kill === null || $this->death === null || $this->kill + $this->death === 0) {
            return null;
        }
        return $this->kill / ($this->kill + $this->death);
    }

    public function saveEditHistory(): bool
    {
        if ($this->skipSaveHistory) {
            return true;
        }

        if ($this->dirtyAttributes === []) {
            return true;
        }

        if (($before = static::findOne(['id' => $this->id])) === null) {
            return true;
        }

        return $this->saveEditHistoryImpl(
            Json::encode($before->toJsonArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            Json::encode($this->toJsonArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    public function saveDeleteHistory(): bool
    {
        if ($this->skipSaveHistory) {
            return true;
        }

        return $this->saveEditHistoryImpl(
            Json::encode(['id' => $this->id], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            Json::encode(['_id' => 'deleted'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    protected function saveEditHistoryImpl(string $jsonBefore, string $jsonAfter): bool
    {
        try {
            $diff = Differ::diff($jsonBefore, $jsonAfter);
            if ($diff === null || $diff === '') {
                return true;
            }

            $edit = new BattleEditHistory();
            $edit->battle_id = $this->id;
            $edit->diff = $diff;
            $edit->at = new Now();
            return !!$edit->save();
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getCreatedAt(): int
    {
        return new DateTimeImmutable($this->at)->getTimestamp();
    }
}
