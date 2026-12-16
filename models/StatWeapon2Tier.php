<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\TypeHelper;
use app\models\query\StatWeapon2TierQuery;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Query;

use function array_map;
use function max;
use function min;
use function sqrt;
use function strcmp;
use function substr;
use function usort;
use function version_compare;
use function vsprintf;

/**
 * This is the model class for table "stat_weapon2_tier".
 *
 * @property int $id
 * @property int $version_group_id
 * @property string $month
 * @property int $rule_id
 * @property int $weapon_id
 * @property int $players_count
 * @property int $win_count
 * @property float $win_percent
 * @property float $avg_kill
 * @property float $med_kill
 * @property float $stderr_kill
 * @property float $stddev_kill
 * @property float $avg_death
 * @property float $med_death
 * @property float $stderr_death
 * @property float $stddev_death
 * @property string $updated_at
 *
 * @property Rule2 $rule
 * @property SplatoonVersionGroup2 $versionGroup
 * @property Weapon2 $weapon
 */
final class StatWeapon2Tier extends ActiveRecord
{
    public const int PLAYERS_COUNT_THRESHOLD = 50;

    #[Override]
    public static function find(): StatWeapon2TierQuery
    {
        return new StatWeapon2TierQuery(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon2_tier';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [
                [
                    'version_group_id',
                    'month',
                    'rule_id',
                    'weapon_id',
                    'players_count',
                    'win_count',
                    'win_percent',
                    'avg_kill',
                    'med_kill',
                    'stderr_kill',
                    'stddev_kill',
                    'avg_death',
                    'med_death',
                    'stderr_death',
                    'stddev_death',
                    'updated_at',
                ],
                'required',
            ],
            [['version_group_id', 'rule_id', 'weapon_id', 'players_count', 'win_count'], 'default',
                'value' => null,
            ],
            [['version_group_id', 'rule_id', 'weapon_id', 'players_count', 'win_count'], 'integer'],
            [['month', 'updated_at'], 'safe'],
            [
                [
                    'win_percent',
                    'avg_kill',
                    'med_kill',
                    'stderr_kill',
                    'stddev_kill',
                    'avg_death',
                    'med_death',
                    'stderr_death',
                    'stddev_death',
                ],
                'number',
            ],
            [['version_group_id', 'month', 'rule_id', 'weapon_id'], 'unique',
                'targetAttribute' => ['version_group_id', 'month', 'rule_id', 'weapon_id'],
            ],
            [['rule_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Rule2::class,
                'targetAttribute' => ['rule_id' => 'id'],
            ],
            [['version_group_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => SplatoonVersionGroup2::class,
                'targetAttribute' => ['version_group_id' => 'id'],
            ],
            [['weapon_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Weapon2::class,
                'targetAttribute' => ['weapon_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'version_group_id' => 'Version Group ID',
            'month' => 'Month',
            'rule_id' => 'Rule ID',
            'weapon_id' => 'Weapon ID',
            'players_count' => 'Players Count',
            'win_count' => 'Win Count',
            'win_percent' => 'Win Percent',
            'avg_kill' => 'Avg Kill',
            'med_kill' => 'Med Kill',
            'stderr_kill' => 'Stderr Kill',
            'stddev_kill' => 'Stddev Kill',
            'avg_death' => 'Avg Death',
            'med_death' => 'Med Death',
            'stderr_death' => 'Stderr Death',
            'stddev_death' => 'Stddev Death',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Rule2>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersionGroup2>
     */
    public function getVersionGroup(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersionGroup2::class, ['id' => 'version_group_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    /**
     * Returns the lower bound, the win rate and the upper bound, or the win rate alone with no error
     *
     * @return array{float|int, float|int, float|int}|array{null, float|int, null}|null
     */
    public function getWinRates(): ?array
    {
        if ($this->players_count < 1) {
            return null;
        }
        $rate = (int)$this->win_count / (int)$this->players_count;
        $errorPctPt = $this->getErrorPoint();
        if ($errorPctPt === null) {
            return [null, $rate, null];
        }

        return [
            max(0, $rate - $errorPctPt / 100),
            $rate,
            min(1, $rate + $errorPctPt / 100),
        ];
    }

    public function getErrorPoint(): ?float
    {
        $stdError = $this->calcError();
        return $stdError === null
            ? null
            : $stdError * 100 * 2;
    }

    public function calcError(): ?float
    {
        $battles = (int)$this->players_count;
        $wins = (int)$this->win_count;

        if ($battles < 1 || $wins < 0) {
            return null;
        }

        // ref. http://lfics81.techblog.jp/archives/2982884.html
        $winRate = $wins / $battles;
        $s = sqrt($battles / ($battles - 1.5) * $winRate * (1.0 - $winRate));
        return $s / sqrt($battles);
    }

    /**
     * @return array<string, array{month: string, vTag: string, vName: string}>
     */
    public static function getDateVersionPatterns(Rule2 $rule): array
    {
        $list = array_map(
            // The tag and the name of a version group are nullable; show them as empty, as before
            static fn (array $row): array => [
                'vtag' => TypeHelper::stringOrNull($row['vtag']) ?? '',
                'vname' => TypeHelper::stringOrNull($row['vname']) ?? '',
                'month' => TypeHelper::string($row['month']),
            ],
            new Query()
                ->select([
                    'vtag' => 'MAX({{v}}.[[tag]])',
                    'vname' => 'MAX({{v}}.[[name]])',
                    'month' => '{{t}}.[[month]]',
                ])
                ->from(['t' => static::tableName()])
                ->innerJoin(
                    ['v' => SplatoonVersionGroup2::tableName()],
                    '{{t}}.[[version_group_id]] = {{v}}.[[id]]',
                )
                ->andWhere(['{{t}}.[[rule_id]]' => $rule->id])
                ->groupBy([
                    't.version_group_id',
                    't.month',
                ])
                ->andHaving(['>=', 'MAX({{t}}.[[players_count]])', static::PLAYERS_COUNT_THRESHOLD])
                ->all(),
        );
        usort($list, static fn (array $a, array $b): int => version_compare($b['vtag'], $a['vtag'])
                ?: strcmp($b['month'], $a['month']));
        $results = [];
        foreach ($list as $row) {
            $month = substr($row['month'], 0, 7);
            $results[vsprintf('v%s@%s', [$row['vtag'], $month])] = [
                'month' => $month,
                'vTag' => $row['vtag'],
                'vName' => $row['vname'],
            ];
        }

        return $results;
    }
}
