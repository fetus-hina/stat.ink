<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Throwable;
use Yii;
use app\attributes\Behavior;
use app\attributes\CustomQuery;
use app\attributes\ExternalLabels;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\behaviors\Battle2PeriodBehavior;
use app\components\behaviors\Battle2VersionBehavior;
use app\components\behaviors\ClientUuidBehavior;
use app\components\behaviors\KillRateBehavior;
use app\components\behaviors\KillRatioBehavior;
use app\components\behaviors\NowIfBlankBehavior;
use app\components\behaviors\RemoteAddrBehavior;
use app\components\behaviors\RemotePortBehavior;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\components\jobs\UserStatsJob;
use app\models\Ability2;
use app\models\Ability2Info;
use app\models\Battle2;
use app\models\BattleDeathReason2;
use app\models\BattleEvents2;
use app\models\BattleImage2;
use app\models\BattleImageType;
use app\models\BattlePlayer2;
use app\models\Freshness2;
use app\models\UserWeapon2;
use app\models\query\Battle2Query;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveQuery;
use yii\db\AfterSaveEvent;
use yii\db\BaseActiveRecord;
use yii\db\Query;
use yii\helpers\Json;

use function array_any;
use function array_filter;
use function array_key_exists;
use function array_map;
use function array_unique;
use function count;
use function hash;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function ksort;
use function preg_match;
use function sort;
use function sprintf;
use function str_replace;
use function strcmp;
use function substr;
use function trim;
use function uasort;
use function ucwords;
use function version_compare;

use const SORT_ASC;
use const SORT_STRING;

/**
 * Implements what gii does not generate for Battle2
 *
 * @property-read array<string, mixed> $extraData
 * @property-read BattleImage2|null $battleImageGear
 * @property-read BattleImage2|null $battleImageJudge
 * @property-read BattleImage2|null $battleImageResult
 * @property-read BattleDeathReason2[] $battleDeathReasons
 * @property-read BattlePlayer2[] $battlePlayers
 * @property-read BattlePlayer2[] $battlePlayersPure
 * @property-read BattleEvents2|null $events
 * @property-read Freshness2|null $freshnessModel
 * @property-read int|null $inked
 * @property-read int|null $elapsedTime
 * @property-read int|null $assist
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
#[InjectTo([Battle2::class])]
#[CustomQuery(Battle2Query::class)]
#[Behavior(TimestampBehavior::class)]
#[Behavior(RemoteAddrBehavior::class)]
#[Behavior(RemotePortBehavior::class)]
#[Behavior(NowIfBlankBehavior::class, config: ['attribute' => 'end_at'])]
// CLIENT_UUID_NAMESPACE, which an attribute of the trait cannot refer to (Battle2Test checks that they match)
#[Behavior(ClientUuidBehavior::class, config: ['namespace' => '15de9082-1c7b-11e7-8f94-001b21a098c2'])]
#[Behavior(KillRatioBehavior::class)]
#[Behavior(KillRateBehavior::class)]
#[Behavior(Battle2VersionBehavior::class)]
#[Behavior(Battle2PeriodBehavior::class)]
// An updated battle is not used for the statistics
#[Behavior(AttributeBehavior::class, config: [
    'attributes' => [
        BaseActiveRecord::EVENT_BEFORE_UPDATE => ['is_automated', 'use_for_entire'],
    ],
    'value' => false,
])]
#[ExternalRules(ExternalRules::APPEND, 'rangeRules')]
#[ExternalLabels(ExternalLabels::MERGE, 'translatedLabels')]
trait Battle2Trait
{
    public const string CLIENT_UUID_NAMESPACE = '15de9082-1c7b-11e7-8f94-001b21a098c2';

    public int|string|null $freshness_id = null;

    /**
     * @var array{key: string, value: array<string, Ability2Info>|null}|null
     */
    private ?array $gearAbilitySummary = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        foreach ($this->events() as $event => $handler) {
            $this->on($event, $handler);
        }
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

    /**
     * Returns the UUID that the battle keeps for the ID that a client gives to it
     *
     * @see ClientUuidBehavior::createUuid()
     */
    public static function createClientUuid(mixed $value): string
    {
        return ClientUuidBehavior::createUuid($value, self::CLIENT_UUID_NAMESPACE);
    }

    /**
     * @return list<array<mixed>>
     */
    private function rangeRules(): array
    {
        return [
            [['rank_exp', 'rank_after_exp'], 'integer', 'min' => 0, 'max' => 50],
            [['fest_exp', 'fest_exp_after'], 'integer', 'min' => 0, 'max' => 999],
            [['splatnet_number'], 'integer', 'min' => 1],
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
            [['client_uuid'], 'match',
                'pattern' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function translatedLabels(): array
    {
        return [
            'map_id' => Yii::t('app', 'Stage'),
            'weapon_id' => Yii::t('app', 'Weapon'),
            'level' => Yii::t('app', 'Level'),
            'level_after' => Yii::t('app-battle', 'Level (after the battle)'),
            'rank_id' => Yii::t('app', 'Rank'),
            'rank_after_id' => Yii::t('app-battle', 'Rank (after the battle)'),
            'rank_in_team' => Yii::t('app-battle', 'Rank in Team'),
            'kill' => Yii::t('app-results', 'Kills'),
            'death' => Yii::t('app-results', 'Deaths'),
            'special' => Yii::t('app-results', 'Specials'),
            'kill_ratio' => Yii::t('app-results', 'Kill Ratio'),
            'kill_rate' => Yii::t('app-results', 'Kill Rate'),
            'max_kill_combo' => Yii::t('app-battle', 'Max Kill Combo'),
            'max_kill_streak' => Yii::t('app-battle', 'Max Kill Streak'),
            'note' => Yii::t('app', 'Note'),
            'private_note' => Yii::t('app', 'Note (private)'),
            'link_url' => Yii::t('app', 'URL related to this battle'),
            'ua_variables' => Yii::t('app', 'Extra Data'),
            'species_id' => Yii::t('app', 'Species'),
            'fest_title_id' => Yii::t('app-battle', 'Splatfest Title'),
            'fest_power' => Yii::t('app', 'Splatfest Power'),
            'my_team_estimate_fest_power' => Yii::t('app', 'My team\'s splatfest power'),
            'his_team_estimate_fest_power' => Yii::t('app', 'Their team\'s splatfest power'),
            'start_at' => Yii::t('app-battle', 'Battle Start'),
            'end_at' => Yii::t('app-battle', 'Battle End'),
            'created_at' => Yii::t('app', 'Data Sent'),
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
     * @return ActiveQuery<BattleDeathReason2>
     */
    public function getBattleDeathReasons(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason2::class, ['battle_id' => 'id'])
            ->with('reason')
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
     * @return ActiveQuery<BattleEvents2>
     */
    public function getEvents(): ActiveQuery
    {
        return $this->hasOne(BattleEvents2::class, ['id' => 'id']);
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
        // A JSON string in the jsonb column, or the decoded array
        $json = $this->getAttribute('ua_variables');
        if (TypeHelper::isBlank($json)) {
            return [];
        }
        try {
            return (static function () use ($json): array {
                $decoded = is_string($json) ? Json::decode($json) : $json;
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
