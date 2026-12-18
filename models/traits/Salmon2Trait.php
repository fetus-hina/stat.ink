<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Yii;
use app\attributes\Behavior;
use app\attributes\CustomQuery;
use app\attributes\ExternalLabels;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\models\Salmon2;
use app\models\Salmon2Query;
use app\models\SalmonBoss2;
use app\models\SalmonBossAppearance2;
use app\models\SalmonPlayer2;
use app\models\SalmonWave2;
use stdClass;
use yii\db\ActiveQuery;
use yii\db\Query;
use yii\helpers\ArrayHelper;

use function array_filter;
use function array_find;
use function array_map;
use function array_merge;
use function array_reduce;
use function array_values;
use function implode;
use function min;
use function preg_replace;
use function range;
use function sprintf;
use function strtolower;
use function usort;

use const SORT_ASC;
use const SORT_DESC;

/**
 * Implements what gii does not generate for Salmon2
 *
 * @property SalmonBossAppearance2[] $bossAppearances
 * @property SalmonPlayer2[] $players
 * @property-read SalmonWave2[] $waves
 * @property-read bool $isEditable
 * @property-read SalmonPlayer2|null $myData
 * @property-read list<int>|null $quota
 * @property-read list<stdClass|null>|null $teamTotalGoldenEggsPerWave
 * @property-read list<int|null>|null $teamTotalPowerEggsPerWave
 */
#[InjectTo([Salmon2::class])]
#[CustomQuery(Salmon2Query::class)]
#[Behavior(TimestampBehavior::class)]
#[ExternalLabels(ExternalLabels::MERGE, 'translatedLabels')]
trait Salmon2Trait
{
    /**
     * The bosses in the order of the names, for the CSV of the jobs
     *
     * @var list<SalmonBoss2>|null
     */
    private static ?array $bossesByName = null;

    /**
     * @return ActiveQuery<SalmonBossAppearance2>
     */
    public function getBossAppearances(): ActiveQuery
    {
        return $this->hasMany(SalmonBossAppearance2::class, ['salmon_id' => 'id'])
            ->with('boss');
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
     * @return array<string, string>
     */
    private function translatedLabels(): array
    {
        return [
            'splatnet_number' => Yii::t('app', 'SplatNet #'),
            'stage_id' => Yii::t('app', 'Stage'),
            'danger_rate' => Yii::t('app-salmon2', 'Hazard Level'),
            'shift_period' => Yii::t('app-salmon2', 'Rotation'),
            'start_at' => Yii::t('app-salmon2', 'Job Started'),
            'end_at' => Yii::t('app-salmon2', 'Job Ended'),
            'note' => Yii::t('app', 'Note'),
            'private_note' => Yii::t('app', 'Note (private)'),
            'link_url' => Yii::t('app-salmon2', 'URL related to this job'),
            'agent_id' => Yii::t('app', 'User Agent'),
            'created_at' => Yii::t('app', 'Data Sent'),
        ];
    }
}
