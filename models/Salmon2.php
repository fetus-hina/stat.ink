<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Throwable;
use Yii;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use stdClass;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_filter;
use function array_find;
use function array_map;
use function array_merge;
use function array_reduce;
use function array_values;
use function filter_var;
use function implode;
use function is_int;
use function min;
use function preg_replace;
use function range;
use function sprintf;
use function strtolower;
use function usort;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;
use const SORT_DESC;

/**
 * This is the model class for table "salmon2".
 *
 * @property int $id
 * @property int $user_id
 * @property string $uuid
 * @property int|null $splatnet_number
 * @property int|null $stage_id
 * @property int|null $clear_waves
 * @property int|null $fail_reason_id
 * @property int|null $title_before_id
 * @property int|null $title_before_exp
 * @property int|null $title_after_id
 * @property int|null $title_after_exp
 * @property numeric-string|null $danger_rate
 * @property int|null $shift_period
 * @property string|null $start_at
 * @property string|null $end_at
 * @property string|null $note
 * @property string|null $private_note
 * @property string|null $link_url
 * @property bool|null $is_automated
 * @property int|null $agent_id
 * @property string|null $remote_addr
 * @property int|null $remote_port
 * @property string $created_at
 * @property string $updated_at
 *
 * @property Agent|null $agent
 * @property SalmonFailReason2|null $failReason
 * @property SalmonMap2|null $stage
 * @property SalmonTitle2|null $titleBefore
 * @property SalmonTitle2|null $titleAfter
 * @property User $user
 * @property SalmonBossAppearance2[] $bossAppearances
 * @property SalmonBoss2[] $bosses
 * @property SalmonPlayer2[] $players
 * @property SalmonWave2[] $salmonWave2s
 *
 * @property-read SalmonWave2[] $waves
 * @property-read bool $isEditable
 * @property-read SalmonPlayer2|null $myData
 * @property-read list<int>|null $quota
 * @property-read list<stdClass|null>|null $teamTotalGoldenEggsPerWave
 * @property-read list<int|null>|null $teamTotalPowerEggsPerWave
 */
final class Salmon2 extends ActiveRecord
{
    use openapi\Util;

    /**
     * The bosses in the order of the names, for the CSV of the jobs
     *
     * @var list<SalmonBoss2>|null
     */
    private static ?array $bossesByName = null;

    public static function getRoughCount(): ?int
    {
        try {
            $count = filter_var(
                new Query()
                    ->select('[[last_value]]')
                    ->from('{{salmon2_id_seq}}')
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
    public static function find(): Salmon2Query
    {
        return new Salmon2Query(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'salmon2';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'uuid'], 'required'],
            [['user_id', 'splatnet_number', 'stage_id', 'clear_waves'], 'default', 'value' => null],
            [['fail_reason_id', 'title_before_id', 'title_before_exp'], 'default', 'value' => null],
            [['title_after_id', 'title_after_exp', 'shift_period'], 'default', 'value' => null],
            [['agent_id', 'remote_port'], 'default', 'value' => null],
            [['user_id', 'splatnet_number', 'stage_id', 'clear_waves'], 'integer'],
            [['fail_reason_id', 'title_before_id', 'title_before_exp', 'title_after_id'], 'integer'],
            [['title_after_exp', 'shift_period', 'agent_id', 'remote_port'], 'integer'],
            [['uuid', 'note', 'private_note', 'link_url', 'remote_addr'], 'string'],
            [['danger_rate'], 'number'],
            [['start_at', 'end_at', 'created_at', 'updated_at'], 'safe'],
            [['is_automated'], 'boolean'],
            [['agent_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Agent::class,
                'targetAttribute' => ['agent_id' => 'id'],
            ],
            [['fail_reason_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonFailReason2::class,
                'targetAttribute' => ['fail_reason_id' => 'id'],
            ],
            [['stage_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonMap2::class,
                'targetAttribute' => ['stage_id' => 'id'],
            ],
            [['title_before_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonTitle2::class,
                'targetAttribute' => ['title_before_id' => 'id'],
            ],
            [['title_after_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonTitle2::class,
                'targetAttribute' => ['title_after_id' => 'id'],
            ],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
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
            'uuid' => 'Uuid',
            'splatnet_number' => Yii::t('app', 'SplatNet #'),
            'stage_id' => Yii::t('app', 'Stage'),
            'clear_waves' => 'Clear Waves',
            'fail_reason_id' => 'Fail Reason ID',
            'title_before_id' => 'Title Before ID',
            'title_before_exp' => 'Title Before Exp',
            'title_after_id' => 'Title After ID',
            'title_after_exp' => 'Title After Exp',
            'danger_rate' => Yii::t('app-salmon2', 'Hazard Level'),
            'shift_period' => Yii::t('app-salmon2', 'Rotation'),
            'start_at' => Yii::t('app-salmon2', 'Job Started'),
            'end_at' => Yii::t('app-salmon2', 'Job Ended'),
            'note' => Yii::t('app', 'Note'),
            'private_note' => Yii::t('app', 'Note (private)'),
            'link_url' => Yii::t('app-salmon2', 'URL related to this job'),
            'is_automated' => 'Is Automated',
            'agent_id' => Yii::t('app', 'User Agent'),
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'created_at' => Yii::t('app', 'Data Sent'),
            'updated_at' => 'Updated At',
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
     * @return ActiveQuery<SalmonFailReason2>
     */
    public function getFailReason(): ActiveQuery
    {
        return $this->hasOne(SalmonFailReason2::class, ['id' => 'fail_reason_id']);
    }

    /**
     * @return ActiveQuery<SalmonMap2>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap2::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle2>
     */
    public function getTitleBefore(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle2::class, ['id' => 'title_before_id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle2>
     */
    public function getTitleAfter(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle2::class, ['id' => 'title_after_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<SalmonBossAppearance2>
     */
    public function getBossAppearances(): ActiveQuery
    {
        return $this->hasMany(SalmonBossAppearance2::class, ['salmon_id' => 'id'])
            ->with('boss');
    }

    /**
     * @return ActiveQuery<SalmonBoss2>
     */
    public function getBosses(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss2::class, ['id' => 'boss_id'])
            ->viaTable('salmon_boss_appearance2', ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave2>
     */
    public function getWaves(): ActiveQuery
    {
        return $this->hasMany(SalmonWave2::class, ['salmon_id' => 'id'])
            ->orderBy(['salmon_wave2.wave' => SORT_ASC])
            ->with(['event', 'water']);
    }

    /**
     * @return ActiveQuery<SalmonWave2>
     */
    public function getSalmonWave2s(): ActiveQuery
    {
        return $this->getWaves();
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getPlayers(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer2::class, ['work_id' => 'id'])
            ->with([
                'bossKills',
                'forceBlackout',
                'gender',
                'special',
                'specialUses',
                'species',
                'weapons',
            ])
            ->orderBy(['salmon_player2.id' => SORT_ASC]);
    }

    public function getMyData(): ?SalmonPlayer2
    {
        if (($list = $this->players) === []) {
            return null;
        }

        return array_find($list, static fn (SalmonPlayer2 $player): bool => (bool)$player->is_me);
    }

    /**
     * @return list<SalmonPlayer2>|null
     */
    public function getTeamMates(): ?array
    {
        if (($list = $this->players) === []) {
            return null;
        }

        return array_values(array_filter($list, static fn (SalmonPlayer2 $player): bool => !$player->is_me));
    }

    /**
     * @var list<SalmonPlayer2>|false|null
     */
    private array|false|null $sortedPlayersCache = false;

    /**
     * @return list<SalmonPlayer2>|null
     */
    public function getSortedPlayers(): ?array
    {
        if ($this->sortedPlayersCache === false) {
            if (($list = $this->players) === []) {
                $this->sortedPlayersCache = null;
                return null;
            }

            usort($list, static function (SalmonPlayer2 $player1, SalmonPlayer2 $player2): int {
                if ($player1->is_me) {
                    return -1;
                }

                if ($player2->is_me) {
                    return 1;
                }

                return $player1->id <=> $player2->id;
            });

            $this->sortedPlayersCache = $list;
        }

        return $this->sortedPlayersCache;
    }

    public function getPrevious(): ?self
    {
        return static::find()
            ->andWhere(['and',
                ['user_id' => $this->user_id],
                ['<', 'id', $this->id],
            ])
            ->orderBy(['id' => SORT_DESC])
            ->limit(1)
            ->one();
    }

    public function getNext(): ?self
    {
        return static::find()
            ->andWhere(['and',
                ['user_id' => $this->user_id],
                ['>', 'id', $this->id],
            ])
            ->orderBy(['id' => SORT_ASC])
            ->limit(1)
            ->one();
    }

    public function getPreviousBySplatNetNumber(): ?self
    {
        $subQuery = new Query()
            ->select([
                'id' => 'salmon_old.id',
            ])
            ->from('salmon2 salmon_old')
            ->innerJoin('salmon_player2 player_old', implode(' AND ', [
                'salmon_old.id = player_old.work_id',
                'player_old.is_me = TRUE',
            ]))
            ->innerJoin('salmon2 salmon_new', implode(' AND ', [
                'salmon_old.user_id = salmon_new.user_id',
                'salmon_old.splatnet_number + 1 = salmon_new.splatnet_number',
                'salmon_old.stage_id = salmon_new.stage_id',
                'salmon_old.shift_period = salmon_new.shift_period',
            ]))
            ->innerJoin('salmon_player2 player_new', implode(' AND ', [
                'salmon_new.id = player_new.work_id',
                'player_new.is_me = TRUE',
                'player_old.splatnet_id = player_new.splatnet_id',
            ]))
            ->where(['salmon_new.id' => $this->id]);

        return static::find()
            ->andWhere(['id' => $subQuery])
            ->limit(1)
            ->one();
    }

    public function getIsCleared(): ?bool
    {
        if ($this->clear_waves === null) {
            return null;
        }

        return $this->clear_waves >= 3;
    }

    public function getIsFailed(): ?bool
    {
        $cleared = $this->getIsCleared();
        if ($cleared === null) {
            return null;
        }

        return !$cleared;
    }

    public function getPlayWaves(): ?int
    {
        if ($this->clear_waves === null) {
            return null;
        }

        return min(3, $this->clear_waves + 1);
    }

    public function getGoldenPerWave(): ?float
    {
        $myData = $this->getMyData();
        $waves = $this->getPlayWaves();
        if ($myData === null || ($waves ?? 0) === 0) {
            return null;
        }

        return (int)$myData->golden_egg_delivered / $waves;
    }

    public function getPwrEggsPerWave(): ?float
    {
        $myData = $this->getMyData();
        $waves = $this->getPlayWaves();
        if ($myData === null || ($waves ?? 0) === 0) {
            return null;
        }

        return (int)$myData->power_egg_collected / $waves;
    }

    public function getTeamTotalGoldenEggs(): ?int
    {
        if ($this->waves === []) {
            return null;
        }

        return array_reduce(
            $this->waves,
            static function (?int $carry, SalmonWave2 $item): ?int {
                if ($carry === null || $item->golden_egg_delivered === null) {
                    return null;
                }
                return $carry + $item->golden_egg_delivered;
            },
            0,
        );
    }

    /**
     * @return list<stdClass|null>|null
     */
    public function getTeamTotalGoldenEggsPerWave(): ?array
    {
        if ($this->waves === []) {
            return null;
        }

        return array_map(
            static function (SalmonWave2 $item): ?stdClass {
                if ($item->golden_egg_delivered === null) {
                    return null;
                }

                return (object)[
                    'quota' => $item->golden_egg_quota,
                    'delivered' => $item->golden_egg_delivered,
                ];
            },
            array_values($this->waves),
        );
    }

    public function getTeamTotalPowerEggs(): ?int
    {
        if ($this->waves === []) {
            return null;
        }

        return array_reduce(
            $this->waves,
            static function (?int $carry, SalmonWave2 $item): ?int {
                if ($carry === null || $item->power_egg_collected === null) {
                    return null;
                }
                return $carry + $item->power_egg_collected;
            },
            0,
        );
    }

    /**
     * @return list<int|null>|null
     */
    public function getTeamTotalPowerEggsPerWave(): ?array
    {
        if ($this->waves === []) {
            return null;
        }

        return array_map(
            static fn (SalmonWave2 $item): ?int => $item->power_egg_collected,
            array_values($this->waves),
        );
    }

    /**
     * @return list<int>|null
     */
    public function getQuota(): ?array
    {
        if ($this->danger_rate === null) {
            return null;
        }
        $danger = (float)$this->danger_rate;
        $data = [
            [200, [21, 23, 25]],
            [189, [20, 22, 24]],
            [187.6, [20, 21, 23]],
            [177.8, [19, 21, 23]],
            [175, [19, 20, 22]],
            [166.8, [18, 20, 22]],
            [162.6, [18, 19, 21]],
            [155.6, [17, 19, 21]],
            [150, [17, 18, 20]],
            [144.6, [16, 18, 20]],
            [137.6, [16, 17, 19]],
            [133.4, [15, 17, 19]],
            [125, [15, 16, 18]],
            [122.4, [14, 16, 18]],
            [112.6, [14, 15, 17]],
            [111.2, [13, 15, 17]],
            [100, [13, 14, 16]],
            [ 93.4, [12, 13, 15]],
            [ 86.8, [11, 12, 14]],
            [ 80, [10, 11, 13]],
            [ 70, [ 9, 10, 12]],
            [ 60, [ 8, 9, 11]],
            [ 40, [ 7, 8, 10]],
            [ 30, [ 6, 7, 9]],
            [ 20, [ 6, 7, 8]],
            [ 14, [ 5, 6, 7]],
            [ 8, [ 4, 5, 6]],
            [ 4, [ 3, 4, 5]],
            [ 0, [ 2, 3, 4]],
        ];

        foreach ($data as $_) {
            [$minDanger, $quota] = $_;
            if ($minDanger <= $danger) {
                return $quota;
            }
        }

        // Why!?
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        $isCleared = $this->clear_waves === null ? null : ($this->clear_waves >= 3);
        $gender = null;
        if (($myData = $this->getMyData()) !== null) {
            $gender = $myData->gender;
        }

        return [
            'id' => (int)$this->id,
            'uuid' => $this->uuid,
            'splatnet_number' => (int)$this->splatnet_number,
            'url' => Url::to(['salmon/view',
                'screen_name' => $this->user->screen_name,
                'id' => $this->id,
            ], true),
            'api_endpoint' => Url::to(['api-v2-salmon/view',
                'id' => $this->id,
            ], true),
            'user' => $this->user->toSalmonJsonArray(),
            'stage' => $this->stage_id !== null ? $this->stage?->toJsonArray() : null,
            'is_cleared' => $isCleared,
            'fail_reason' => $isCleared === false && $this->fail_reason_id !== null
                ? $this->failReason?->toJsonArray()
                : null,
            'clear_waves' => $this->clear_waves,
            'danger_rate' => $this->danger_rate,
            'quota' => $this->getQuota(),
            'title' => $this->title_before_id !== null ? $this->titleBefore?->toJsonArray($gender) : null,
            'title_exp' => $this->title_before_exp,
            'title_after' => $this->title_after_id !== null ? $this->titleAfter?->toJsonArray($gender) : null,
            'title_exp_after' => $this->title_after_exp,
            'boss_appearances' => $this->getBossAppearancesMap(),
            'waves' => $this->getWavesMap(),
            'my_data' => $myData !== null ? $myData->toJsonArray() : null,
            'teammates' => $this->getTeammatesMap(),
            'agent' => [
                'name' => $this->agent !== null ? $this->agent->name : null,
                'version' => $this->agent !== null ? $this->agent->version : null,
            ],
            'automated' => $this->is_automated === true,
            'note' => (string)$this->note !== '' ? $this->note : null,
            'link_url' => (string)$this->link_url !== '' ? $this->link_url : null,
            'shift_start_at' => $this->shift_period !== null
                ? DateTimeFormatter::unixTimeToJsonTime(
                    BattleHelper::periodToRange2($this->shift_period)[0],
                )
                : null,
            'start_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->start_at)),
            'end_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->end_at)),
            'register_at' => DateTimeFormatter::dateTimeToJsonTime(new DateTimeImmutable($this->created_at)),
        ];
    }

    /**
     * @return string[]
     */
    public static function csvArraySchema(): array
    {
        return array_map(TypeHelper::string(...), ArrayHelper::toFlatten(array_merge(
            [
                'statink_id',
                'rotation_period',
                'shift_start',
                'shift_start',
                'splatnet_number',
                'stage_key',
                'stage_name',
                'clear_wave',
                'fail_reason',
                'fail_reason',
                'hazard_level',
                'title_before',
                'title_before',
                'title_before',
                'title_after',
                'title_after',
                'title_after',
            ],
            array_map(static fn (int $wave): array => [
                "w{$wave}_event",
                "w{$wave}_event",
                "w{$wave}_water",
                "w{$wave}_water",
                "w{$wave}_quota",
                "w{$wave}_delivers",
                "w{$wave}_appearances",
                "w{$wave}_pwr_eggs",
            ], range(1, 3)),
            array_map(static function (int $i): array {
                $prefix = $i === 0 ? 'player' : "mate{$i}";
                return [
                    "{$prefix}_id",
                    "{$prefix}_name",
                    "{$prefix}_w1_weapon",
                    "{$prefix}_w1_weapon",
                    "{$prefix}_w2_weapon",
                    "{$prefix}_w2_weapon",
                    "{$prefix}_w3_weapon",
                    "{$prefix}_w3_weapon",
                    "{$prefix}_special",
                    "{$prefix}_special",
                    "{$prefix}_w1_sp_use",
                    "{$prefix}_w2_sp_use",
                    "{$prefix}_w3_sp_use",
                    "{$prefix}_rescues",
                    "{$prefix}_rescued",
                    "{$prefix}_golden_eggs",
                    "{$prefix}_power_eggs",
                ];
            }, range(0, 3)),
            array_map(static function (SalmonBoss2 $boss): array {
                $prefix = preg_replace('/[^a-z0-9]+/', '_', strtolower($boss->name));
                return [
                    "{$prefix}_appearances",
                    "{$prefix}_player_kills",
                    "{$prefix}_mate1_kills",
                    "{$prefix}_mate2_kills",
                    "{$prefix}_mate3_kills",
                ];
            }, SalmonBoss2::find()->orderBy(['name' => SORT_ASC])->all()),
        )));
    }

    /**
     * @return array<mixed>
     */
    public function toCSVArray(): array
    {
        $gender = null;
        if (($myData = $this->getMyData()) !== null) {
            $gender = $myData->gender;
        }

        $bosses = self::$bossesByName ??= array_values(
            SalmonBoss2::find()->orderBy(['name' => SORT_ASC])->all(),
        );
        if ($this->bossAppearances === []) {
            $bossAppearances = [];
        } else {
            $bossAppearances = ArrayHelper::map($this->bossAppearances, 'boss_id', 'count');
        }

        $players = $this->getSortedPlayers() ?? [];
        $bossKillMap = $this->getBossKillMap();
        $startAt = $this->start_at !== null
            ? new DateTimeImmutable($this->start_at)->setTimezone(new DateTimeZone(Yii::$app->timeZone))
            : null;

        return ArrayHelper::toFlatten(array_merge(
            [
                (string)$this->id,
                (string)$this->shift_period,
                $startAt !== null ? (string)$startAt->getTimestamp() : '',
                $startAt?->format(DateTimeInterface::ATOM) ?? '',
                (string)$this->splatnet_number,
                $this->stage_id !== null ? $this->stage?->key : '',
                $this->stage_id !== null ? Yii::t('app-salmon-map2', $this->stage->name ?? '') : '',
                (string)$this->clear_waves,
                $this->clear_waves === null || $this->clear_waves >= 3 || $this->fail_reason_id === null
                    ? ''
                    : $this->failReason?->key,
                $this->clear_waves === null || $this->clear_waves >= 3 || $this->fail_reason_id === null
                    ? ''
                    : Yii::t('app-salmon2', $this->failReason->name ?? ''),
                $this->danger_rate !== null ? sprintf('%.1f', $this->danger_rate) : '',
                $this->title_before_id !== null ? $this->titleBefore?->key : '',
                $this->title_before_id !== null ? $this->titleBefore?->getTranslatedName($gender) : '',
                $this->title_before_exp,
                $this->title_after_id !== null ? $this->titleAfter?->key : '',
                $this->title_after_id !== null ? $this->titleAfter?->getTranslatedName($gender) : '',
                $this->title_after_exp,
            ],
            array_map(function (int $w): array {
                if (($wave = $this->waves[$w - 1] ?? null) === null) {
                    $quotas = $this->getQuota();
                    return [
                        '', // event
                        '', // event
                        '', // water
                        '', // water
                        ($quotas ?? []) !== [] ? $quotas[$w - 1] : '',
                        '', // delivers
                        '', // appearances
                        '', // power eggs
                    ];
                }

                return [
                    $wave->event_id !== null ? $wave->event?->key : '',
                    $wave->event_id !== null ? Yii::t('app-salmon-event2', $wave->event->name ?? '') : '',
                    $wave->water_id !== null ? $wave->water?->key : '',
                    $wave->water_id !== null ? Yii::t('app-salmon-tide2', $wave->water->name ?? '') : '',
                    $wave->golden_egg_quota,
                    $wave->golden_egg_appearances,
                    $wave->golden_egg_delivered,
                    $wave->power_egg_collected,
                ];
            }, range(1, 3)),
            array_map(static function (int $i) use ($players): array {
                $p = $players[$i] ?? null;
                $weapons = $p !== null ? $p->weapons : [];
                $spUses = $p !== null ? $p->specialUses : [];

                return [
                    $p->splatnet_id ?? '',
                    $p->name ?? '',
                    $weapons[0]->weapon->key ?? '',
                    Yii::t('app-weapon2', $weapons[0]->weapon->name ?? ''),
                    $weapons[1]->weapon->key ?? '',
                    Yii::t('app-weapon2', $weapons[1]->weapon->name ?? ''),
                    $weapons[2]->weapon->key ?? '',
                    Yii::t('app-weapon2', $weapons[2]->weapon->name ?? ''),
                    $p->special->key ?? '',
                    Yii::t('app-special2', $p->special->name ?? ''),
                    $spUses[0]->count ?? '',
                    $spUses[1]->count ?? '',
                    $spUses[2]->count ?? '',
                    $p->rescue ?? '',
                    $p->death ?? '',
                    $p->golden_egg_delivered ?? '',
                    $p->power_egg_collected ?? '',
                ];
            }, range(0, 3)),
            array_map(static fn (SalmonBoss2 $boss): array => [
                (int)($bossAppearances[$boss->id] ?? 0),
                $bossKillMap[0][$boss->id] ?? null,
                $bossKillMap[1][$boss->id] ?? null,
                $bossKillMap[2][$boss->id] ?? null,
                $bossKillMap[3][$boss->id] ?? null,
            ], $bosses),
        ));
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public function getBossAppearancesMap(): ?array
    {
        if ($this->bossAppearances === []) {
            return null;
        }

        return array_map(
            static fn (SalmonBossAppearance2 $bossAppearance): array => $bossAppearance->toJsonArray(),
            array_values($this->bossAppearances),
        );
    }

    /**
     * Returns the bosses that each player defeated: the counts by the boss ID, by the index of the sorted players
     *
     * @return list<array<int, int>>
     */
    public function getBossKillMap(): array
    {
        return array_map(
            static function (SalmonPlayer2 $player): array {
                $counts = [];
                foreach ($player->bossKills as $kill) {
                    $counts[$kill->boss_id] = $kill->count;
                }

                return $counts;
            },
            $this->getSortedPlayers() ?? [],
        );
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public function getWavesMap(): ?array
    {
        if ($this->waves === []) {
            return null;
        }

        return array_map(
            static fn (SalmonWave2 $wave): array => $wave->toJsonArray(),
            array_values($this->waves),
        );
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public function getTeammatesMap(): ?array
    {
        if ((($list = $this->getTeamMates()) ?? []) === []) {
            return null;
        }

        return array_map(
            static fn (SalmonPlayer2 $player): array => $player->toJsonArray(),
            $list,
        );
    }

    public function getIsEditable(): bool
    {
        if (($loggedIn = Yii::$app->user->identity) === null) {
            return false;
        }

        return (int)$loggedIn->id === (int)$this->user_id;
    }

    public function getCreatedAt(): int
    {
        return new DateTimeImmutable($this->created_at)->getTimestamp();
    }

    #[Override]
    public function delete(): int|false
    {
        return Yii::$app->db->transactionEx(function (): int|false {
            $profile = "Delete salmon2 (id={$this->id})";
            Yii::beginProfile($profile, __METHOD__);

            // delete related tables
            foreach ($this->bossAppearances as $_) {
                if (!DeleteResult::isDeleted($_->delete())) {
                    return false;
                }
            }

            foreach ($this->players as $_) {
                if (!DeleteResult::isDeleted($_->delete())) {
                    return false;
                }
            }

            foreach ($this->waves as $_) {
                if (!DeleteResult::isDeleted($_->delete())) {
                    return false;
                }
            }

            // delete me
            $result = parent::delete();
            Yii::endProfile($profile, __METHOD__);
            return $result;
        }, static fn (int|false $result): bool => !DeleteResult::isDeleted($result));
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Salmon Run results'),
            'properties' => [
                'id' => static::oapiRef(openapi\PermanentID::class),
                'uuid' => static::oapiRef(openapi\Uuid::class),
                'splatnet_number' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 1,
                    'description' => Yii::t('app-apidoc2', 'Shift number in SplatNet 2'),
                    'nullable' => true,
                ],
                'url' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'description' => Yii::t('app-apidoc2', 'Public URL'),
                ],
                'api_endpoint' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'description' => Yii::t('app-apidoc2', 'URL for API call'),
                ],
                'user' => static::oapiRef(openapi\UserForSalmon2::class),
                'stage' => array_merge(SalmonMap2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'is_cleared' => [
                    'type' => 'boolean',
                    'nullable' => true,
                    'description' => implode("\n", [
                        Html::encode(Yii::t('app-apidoc2', 'Is player cleared the shift?')),
                        '',
                        static::oapiKeyValueTable(
                            '',
                            'app-apidoc2',
                            [
                                [
                                    'k' => 'true',
                                    'v' => 'Cleared the shift',
                                ],
                                [
                                    'k' => 'false',
                                    'v' => 'Failed the shift',
                                ],
                                [
                                    'k' => 'null',
                                    'v' => 'Unknown result',
                                ],
                            ],
                            'k',
                            'v',
                            Html::encode(Yii::t('app-apidoc2', 'Value')),
                        ),
                    ]),
                ],
                'fail_reason' => static::oapiRef(SalmonFailReason2::class),
                'clear_waves' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'maximum' => 3,
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Number of cleared waves. 3 if cleared, 0 if failed in wave 1.',
                    ),
                ],
                'danger_rate' => [
                    'type' => 'number',
                    'format' => 'float',
                    'minimum' => 0.0,
                    'maximum' => 200.0,
                    'multipleOf' => 0.1,
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Hazard Level, 200.0 = "Hazard Level MAX!!"',
                    ),
                ],
                'quota' => [
                    'type' => 'array',
                    'minItems' => 3,
                    'maxItems' => 3,
                    'nullable' => true,
                    'items' => [
                        'type' => 'integer',
                        'format' => 'int32',
                        'minimum' => 1,
                        'maximum' => 25,
                    ],
                    'description' => Yii::t('app-apidoc2', 'Quotas calculated by Hazard Level'),
                ],
                'title' => array_merge(SalmonTitle2::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Title (before the shift)'),
                    'nullable' => true,
                ]),
                'title_exp' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'maximum' => 999,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Title points (before the shift)'),
                ],
                'title_after' => array_merge(SalmonTitle2::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Title (after the shift)'),
                    'nullable' => true,
                ]),
                'title_exp_after' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'maximum' => 999,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Title points (before the shift)'),
                ],
                'boss_appearances' => [
                    'type' => 'array',
                    'items' => static::oapiRef(SalmonBossAppearance2::class),
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'How many bosses appearances'),
                ],
                'waves' => [
                    'type' => 'array',
                    'items' => static::oapiRef(SalmonWave2::class),
                    'minItems' => 1,
                    'maxItems' => 3,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Wave informations'),
                ],
                'my_data' => array_merge(SalmonPlayer2::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'A play data of this post owner'),
                ]),
                'teammates' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Teammates\' play data'),
                    'items' => static::oapiRef(SalmonPlayer2::class),
                    'minItems' => 1,
                    'maxItems' => 3,
                ],
                'agent' => [
                    'type' => 'object',
                    'description' => Yii::t('app-apidoc2', 'User agent information'),
                    'properties' => [
                        'name' => [
                            'type' => 'string',
                            'nullable' => true,
                            'description' => Yii::t('app-apidoc2', 'Name of the user agent'),
                        ],
                        'version' => [
                            'type' => 'string',
                            'nullable' => true,
                            'description' => Yii::t('app-apidoc2', 'Version of the user agent'),
                        ],
                    ],
                ],
                'automated' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'description' => Yii::t('app-apidoc2', 'Is the post with automated process?'),
                ],
                'note' => [
                    'type' => 'string',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'User note'),
                ],
                'link_url' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'URL that related to this post. (e.g., YouTube video)',
                    ),
                ],
                'shift_start_at' => array_merge(openapi\DateTime::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Which rotation (play window, schedule)',
                    ),
                ]),
                'start_at' => array_merge(openapi\DateTime::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Start time of this shift'),
                ]),
                'end_at' => array_merge(openapi\DateTime::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'End time of this shift'),
                ]),
                'register_at' => array_merge(openapi\DateTime::openApiSchema(), [
                    'nullable' => false,
                    'description' => Yii::t('app-apidoc2', 'Posted time'),
                ]),
            ],
            'example' => [],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            SalmonBossAppearance2::class,
            SalmonFailReason2::class,
            SalmonPlayer2::class,
            SalmonPlayerBossKill2::class,
            SalmonWave2::class,
            openapi\PermanentID::class,
            openapi\UserForSalmon2::class,
            openapi\Uuid::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        $girl = TypeHelper::instanceOf(Gender::findOne(['id' => 2]), Gender::class);
        $title = TypeHelper::instanceOf(
            SalmonTitle2::findOne(['key' => 'profreshional']),
            SalmonTitle2::class,
        )->toJsonArray($girl);
        $bosses = ArrayHelper::map(
            SalmonBoss2::find()->orderBy(['key' => SORT_ASC])->all(),
            'key',
            static fn (SalmonBoss2 $boss): array => $boss->toJsonArray(),
        );
        $bossAppearances = [
            'drizzler' => 6,
            'flyfish' => 7,
            'maws' => 6,
            'scrapper' => 3,
            'steel_eel' => 4,
            'steelhead' => 5,
            'stinger' => 5,
        ];
        $bossStats = [];
        foreach ($bosses as $key => $boss) {
            if (isset($bossAppearances[$key])) {
                $bossStats[$key] = [
                    'boss' => $boss,
                    'count' => $bossAppearances[$key],
                ];
            }
        }
        $weapons = ArrayHelper::map(
            SalmonMainWeapon2::find()
                ->andWhere(['key' => ['splatroller', 'wakaba', 'explosher', 'hydra']])
                ->all(),
            'key',
            static fn (SalmonMainWeapon2 $weapon): array => $weapon->toJsonArray(),
        );

        return [
            'id' => 137857,
            'uuid' => '4c705dd6-7a22-5f04-865d-d87413b0970d',
            'splatnet_number' => 5436,
            'url' => Url::to(['salmon/view', 'screen_name' => 'fetus_hina', 'id' => 137857], true),
            'api_endpoint' => Url::to(['api-v2-salmon/view', 'id' => 137857], true),
            // user
            'stage' => TypeHelper::instanceOf(
                SalmonMap2::findOne(['key' => 'tokishirazu']),
                SalmonMap2::class,
            )->toJsonArray(),
            'is_cleared' => false,
            'fail_reason' => TypeHelper::instanceOf(
                SalmonFailReason2::findOne(['key' => 'wipe_out']),
                SalmonFailReason2::class,
            )->toJsonArray(),
            'clear_waves' => 1,
            'danger_rate' => '174.2',
            'quota' => [18, 20, 22],
            'title' => $title,
            'title_exp' => 410,
            'title_after' => $title,
            'title_exp_after' => 405,
            'boss_appearances' => $bossStats,
            'waves' => [
                [
                    'known_occurrence' => null,
                    'water_level' => TypeHelper::instanceOf(
                        SalmonWaterLevel2::findOne(['key' => 'high']),
                        SalmonWaterLevel2::class,
                    )->toJsonArray(),
                    'golden_egg_quota' => 18,
                    'golden_egg_appearances' => 45,
                    'golden_egg_delivered' => 24,
                    'power_egg_collected' => 846,
                ],
                [
                    'known_occurrence' => null,
                    'water_level' => TypeHelper::instanceOf(
                        SalmonWaterLevel2::findOne(['key' => 'normal']),
                        SalmonWaterLevel2::class,
                    )->toJsonArray(),
                    'golden_egg_quota' => 20,
                    'golden_egg_appearances' => 33,
                    'golden_egg_delivered' => 19,
                    'power_egg_collected' => 681,
                ],
            ],
            'my_data' => [
                'splatnet_id' => '3f6fb10a91b0c551',
                'name' => 'HINA',
                'special' => TypeHelper::instanceOf(
                    Special2::findOne(['key' => 'presser']),
                    Special2::class,
                )->toJsonArray(),
                'rescue' => 3,
                'death' => 3,
                'golden_egg_delivered' => 13,
                'power_egg_collected' => 318,
                'species' => TypeHelper::instanceOf(
                    Species2::findOne(['key' => 'inkling']),
                    Species2::class,
                )->toJsonArray(),
                'gender' => $girl->toJsonArray(),
                'special_uses' => [0, 1],
                'weapons' => [
                    $weapons['wakaba'],
                    $weapons['hydra'],
                ],
                'boss_kills' => [
                    [
                        'boss' => $bosses['stinger'],
                        'count' => 1,
                    ],
                    [
                        'boss' => $bosses['maws'],
                        'count' => 2,
                    ],
                ],
            ],
            'teammates' => null,
            'agent' => [
                'name' => 'splatnet2statink',
                'version' => '1.5.3',
            ],
            'automated' => true,
            'note' => null,
            'link_url' => null,
            'shift_start_at' => DateTimeFormatter::unixTimeToJsonTime(1573106400),
            'start_at' => DateTimeFormatter::unixTimeToJsonTime(1573151096),
            'end_at' => null,
            'register_at' => DateTimeFormatter::unixTimeToJsonTime(1573153689),
        ];
    }
}
