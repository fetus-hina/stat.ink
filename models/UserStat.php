<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateInterval;
use LogicException;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Query;

use function implode;
use function sprintf;

/**
 * This is the model class for table "user_stat".
 *
 * @property int $user_id
 * @property int $battle_count
 * @property numeric-string|null $wp
 * @property numeric-string|null $wp_short
 * @property int $total_kill
 * @property int $total_death
 * @property int $nawabari_count
 * @property numeric-string|null $nawabari_wp
 * @property int $nawabari_kill
 * @property int $nawabari_death
 * @property int $gachi_count
 * @property numeric-string|null $gachi_wp
 * @property int $gachi_kill
 * @property int $gachi_death
 * @property int $total_kd_battle_count
 * @property int $nawabari_inked
 * @property int $nawabari_inked_max
 * @property int $nawabari_inked_battle
 * @property int $gachi_kd_battle
 * @property int $gachi_kill2
 * @property int $gachi_death2
 * @property int $gachi_total_time
 * @property int $gachi_rank_peak
 *
 * @property User $user
 */
final class UserStat extends ActiveRecord
{
    /**
     * The IDs of the rules by their keys
     *
     * @var array<string, int>|null
     */
    private static ?array $ruleIds = null;

    private static ?int $privateLobbyId = null;

    #[Override]
    public static function tableName(): string
    {
        return 'user_stat';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id'], 'required'],
            [['user_id', 'battle_count', 'total_kill', 'total_death', 'total_kd_battle_count'], 'integer'],
            [['nawabari_count', 'nawabari_kill', 'nawabari_death'], 'integer'],
            [['gachi_count', 'gachi_kill', 'gachi_death'], 'integer'],
            [['wp', 'wp_short', 'nawabari_wp', 'gachi_wp'], 'number'],
            [['nawabari_inked', 'nawabari_inked_max', 'nawabari_inked_battle'], 'integer'],
            [['gachi_kd_battle', 'gachi_kill2', 'gachi_death2'], 'integer'],
            [['gachi_total_time'], 'safe'],
            [['gachi_rank_peak'], 'integer'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'battle_count' => 'Battle Count',
            'wp' => 'Wp',
            'wp_short' => 'Wp Short',
            'total_kill' => 'Total Kill',
            'total_death' => 'Total Death',
            'nawabari_count' => 'Nawabari Count',
            'nawabari_wp' => 'Nawabari Wp',
            'nawabari_kill' => 'Nawabari Kill',
            'nawabari_death' => 'Nawabari Death',
            'gachi_count' => 'Gachi Count',
            'gachi_wp' => 'Gachi Wp',
            'gachi_kill' => 'Gachi Kill',
            'gachi_death' => 'Gachi Death',
            'total_kd_battle_count' => 'Total KD Battle Count',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    private static function ruleId(string $key): int
    {
        if (self::$ruleIds === null) {
            self::$ruleIds = [];
            foreach (Rule::find()->all() as $rule) {
                self::$ruleIds[$rule->key] = $rule->id;
            }
        }

        return self::$ruleIds[$key] ?? throw new LogicException("Unknown rule {$key}");
    }

    public function createCurrentData(): static
    {
        $db = Yii::$app->db;

        $condIsNawabari = sprintf('({{battle}}.[[rule_id]] = %d)', self::ruleId('nawabari'));
        $condIsArea = sprintf('({{battle}}.[[rule_id]] = %d)', self::ruleId('area'));
        $condIsYagura = sprintf('({{battle}}.[[rule_id]] = %d)', self::ruleId('yagura'));
        $condIsHoko = sprintf('({{battle}}.[[rule_id]] = %d)', self::ruleId('hoko'));
        $condIsGachi = sprintf('(%s)', implode(' OR ', [
            $condIsArea,
            $condIsYagura,
            $condIsHoko,
        ]));

        self::$privateLobbyId ??= TypeHelper::instanceOf(
            Lobby::findOne(['key' => 'private']),
            Lobby::class,
        )->id;
        $condIsNotPrivate = sprintf(
            '({{battle}}.[[lobby_id]] IS NULL OR {{battle}}.[[lobby_id]] <> %d)',
            self::$privateLobbyId,
        );

        $now = DateTimeHelper::utcNow();
        $from = $now->sub(new DateInterval('PT24H'))->add(new DateInterval('PT1S'));
        $cond24Hours = sprintf(
            '(({{battle}}.[[end_at]] IS NOT NULL) AND ({{battle}}.[[end_at]] BETWEEN %s AND %s))',
            $db->quoteValue($from->format('Y-m-d H:i:sO')),
            $db->quoteValue($now->format('Y-m-d H:i:sO')),
        );

        $condKDPresent = sprintf('(%s)', implode(' AND ', [
            '{{battle}}.[[kill]] IS NOT NULL',
            '{{battle}}.[[death]] IS NOT NULL',
        ]));

        $condBonusPointPresent = '({{turfwar_win_bonus}}.[[bonus]] IS NOT NULL)';

        $condTurfInkedPresent = sprintf('(%s)', implode(' AND ', [
            '{{battle}}.[[my_point]] IS NOT NULL',
            '{{battle}}.[[my_point]] > 0',
            sprintf(
                '{{battle}}.[[my_point]] - (%s) > 0',
                'CASE {{battle}}.[[is_win]] WHEN TRUE THEN {{turfwar_win_bonus}}.[[bonus]] ELSE 0 END',
            ),
        ]));

        $condTimePresent = sprintf('(%s)', implode(' AND ', [
            '{{battle}}.[[start_at]] IS NOT NULL',
            '{{battle}}.[[end_at]] IS NOT NULL',
            '{{battle}}.[[start_at]] < {{battle}}.[[end_at]]',
            "({{battle}}.[[end_at]] - {{battle}}.[[start_at]]) < '10 minutes'::interval",
        ]));

        $column_battle_count = 'COUNT(*)';
        $column_wp = sprintf(
            '(%s * 100.0 / NULLIF(%s, 0))',
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    '{{battle}}.[[is_win]] = TRUE',
                ]),
            ),
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    '{{battle}}.[[is_win]] IS NOT NULL',
                ]),
            ),
        );
        $column_wp_short = sprintf(
            '(%s * 100.0 / NULLIF(%s, 0))',
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $cond24Hours,
                    '{{battle}}.[[is_win]] = TRUE',
                ]),
            ),
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $cond24Hours,
                    '{{battle}}.[[is_win]] IS NOT NULL',
                ]),
            ),
        );
        $column_total_kd_battle_count = sprintf(
            'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condKDPresent,
            ]),
        );
        $column_total_kill = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[kill]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condKDPresent,
            ]),
        );
        $column_total_death = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[death]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condKDPresent,
            ]),
        );
        $column_nawabari_count = sprintf(
            'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsNawabari,
            ]),
        );
        $column_nawabari_wp = sprintf(
            '(%s * 100.0 / NULLIF(%s, 0))',
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $condIsNawabari,
                    '{{battle}}.[[is_win]] = TRUE',
                ]),
            ),
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $condIsNawabari,
                    '{{battle}}.[[is_win]] IS NOT NULL',
                ]),
            ),
        );
        $column_nawabari_kill = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[kill]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsNawabari,
                $condKDPresent,
            ]),
        );
        $column_nawabari_death = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[death]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsNawabari,
                $condKDPresent,
            ]),
        );
        $column_nawabari_inked = sprintf(
            'SUM(CASE WHEN (%1$s AND %2$s) THEN (%4$s - %5$s) WHEN (%1$s AND %3$s) THEN %4$s ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsNawabari,
                $condBonusPointPresent,
                $condTurfInkedPresent,
            ]),
            '{{battle}}.[[is_win]] = TRUE',
            '{{battle}}.[[is_win]] = FALSE',
            '{{battle}}.[[my_point]]',
            '{{turfwar_win_bonus}}.[[bonus]]',
        );
        $column_nawabari_inked_max = sprintf(
            'MAX(CASE WHEN (%1$s AND %2$s) THEN (%4$s - %5$s) WHEN (%1$s AND %3$s) THEN %4$s ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsNawabari,
                $condBonusPointPresent,
                $condTurfInkedPresent,
            ]),
            '{{battle}}.[[is_win]] = TRUE',
            '{{battle}}.[[is_win]] = FALSE',
            '{{battle}}.[[my_point]]',
            '{{turfwar_win_bonus}}.[[bonus]]',
        );

        $column_nawabari_inked_battle = sprintf(
            'SUM(CASE WHEN (%1$s) THEN 1 ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsNawabari,
                $condBonusPointPresent,
                $condTurfInkedPresent,
                '{{battle}}.[[is_win]] IS NOT NULL',
            ]),
        );

        $column_gachi_count = sprintf(
            'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
            ]),
        );
        $column_gachi_wp = sprintf(
            '(%s * 100.0 / NULLIF(%s, 0))',
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $condIsGachi,
                    '{{battle}}.[[is_win]] = TRUE',
                ]),
            ),
            sprintf(
                'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $condIsGachi,
                    '{{battle}}.[[is_win]] IS NOT NULL',
                ]),
            ),
        );
        $column_gachi_kill = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[kill]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
                $condKDPresent,
            ]),
        );
        $column_gachi_death = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[death]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
                $condKDPresent,
            ]),
        );
        $column_gachi_kd_battle = sprintf(
            'SUM(CASE WHEN (%s) THEN 1 ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
                $condKDPresent,
            ]),
        );
        $column_gachi_kill2 = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[kill]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
                $condKDPresent,
                $condTimePresent,
            ]),
        );
        $column_gachi_death2 = sprintf(
            'SUM(CASE WHEN (%s) THEN {{battle}}.[[death]] ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
                $condKDPresent,
                $condTimePresent,
            ]),
        );
        $column_gachi_total_time = sprintf(
            'SUM(CASE WHEN (%s) THEN (%s) ELSE 0 END)',
            implode(' AND ', [
                $condIsNotPrivate,
                $condIsGachi,
                $condKDPresent,
                $condTimePresent,
            ]),
            'EXTRACT(EPOCH FROM ({{battle}}.[[end_at]] - {{battle}}.[[start_at]]))',
        );

        $column_gachi_rank_peak = sprintf(
            'GREATEST(%s, %s)',
            sprintf(
                'MAX(CASE WHEN (%s) THEN (%s) ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $condIsGachi,
                    '{{battle}}.[[rank_id]] IS NOT NULL',
                    '{{battle}}.[[rank_exp]] IS NOT NULL',
                ]),
                '{{rank_before}}.[[int_base]] + {{battle}}.[[rank_exp]]',
            ),
            sprintf(
                'MAX(CASE WHEN (%s) THEN (%s) ELSE 0 END)',
                implode(' AND ', [
                    $condIsNotPrivate,
                    $condIsGachi,
                    '{{battle}}.[[rank_after_id]] IS NOT NULL',
                    '{{battle}}.[[rank_exp_after]] IS NOT NULL',
                ]),
                '{{rank_after}}.[[int_base]] + {{battle}}.[[rank_exp_after]]',
            ),
        );

        $query = new Query()
            ->select([
                'battle_count' => $column_battle_count,
                'wp' => $column_wp,
                'wp_short' => $column_wp_short,
                'total_kill' => $column_total_kill,
                'total_death' => $column_total_death,
                'total_kd_battle_count' => $column_total_kd_battle_count,
                'nawabari_count' => $column_nawabari_count,
                'nawabari_wp' => $column_nawabari_wp,
                'nawabari_kill' => $column_nawabari_kill,
                'nawabari_death' => $column_nawabari_death,
                'nawabari_inked' => $column_nawabari_inked,
                'nawabari_inked_max' => $column_nawabari_inked_max,
                'nawabari_inked_battle' => $column_nawabari_inked_battle,
                'gachi_count' => $column_gachi_count,
                'gachi_wp' => $column_gachi_wp,
                'gachi_kill' => $column_gachi_kill,
                'gachi_death' => $column_gachi_death,
                'gachi_kd_battle' => $column_gachi_kd_battle,
                'gachi_kill2' => $column_gachi_kill2,
                'gachi_death2' => $column_gachi_death2,
                'gachi_total_time' => $column_gachi_total_time,
                'gachi_rank_peak' => $column_gachi_rank_peak,
            ])
            ->from('battle')
            ->leftJoin('turfwar_win_bonus', '{{battle}}.[[bonus_id]] = {{turfwar_win_bonus}}.[[id]]')
            ->leftJoin('rank rank_before', '{{battle}}.[[rank_id]] = {{rank_before}}.[[id]]')
            ->leftJoin('rank rank_after', '{{battle}}.[[rank_after_id]] = {{rank_after}}.[[id]]')
            ->andWhere(['{{battle}}.[[user_id]]' => $this->user_id]);

        $this->setAttributes($query->createCommand()->queryOne() |> TypeHelper::array(...));

        $keys = [
            'battle_count', 'total_kill', 'total_death', 'total_kd_battle_count',
            'nawabari_count', 'nawabari_kill', 'nawabari_death',
            'nawabari_inked', 'nawabari_inked_battle', 'nawabari_inked_max',
            'gachi_count', 'gachi_kill', 'gachi_death',
            'gachi_kd_battle', 'gachi_kill2', 'gachi_death2', 'gachi_total_time', 'gachi_rank_peak',
        ];
        foreach ($keys as $key) {
            $this->$key = (int)$this->$key;
        }
        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'entire' => [
                'battle_count' => $this->battle_count,
                'wp' => $this->wp === null ? null : (float)$this->wp,
                'wp_24h' => $this->wp_short === null ? null : (float)$this->wp_short,
                'kill' => $this->total_kill,
                'death' => $this->total_death,
                'kd_available_battle' => $this->total_kd_battle_count,
            ],
            'nawabari' => [
                'battle_count' => $this->nawabari_count,
                'wp' => $this->nawabari_wp === null ? null : (float)$this->nawabari_wp,
                'kill' => $this->nawabari_kill,
                'death' => $this->nawabari_death,
            ],
            'gachi' => [
                'battle_count' => $this->gachi_count,
                'wp' => $this->gachi_wp === null ? null : (float)$this->gachi_wp,
                'kill' => $this->gachi_kill,
                'death' => $this->gachi_death,
            ],
        ];
    }
}
