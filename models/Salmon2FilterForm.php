<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateInterval;
use DateTimeImmutable;
use Override;
use Yii;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\components\helpers\YearMonth;
use app\components\helpers\db\Now;
use yii\base\Model;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

use function array_keys;
use function array_map;
use function explode;
use function implode;
use function in_array;
use function preg_match;
use function preg_quote;
use function sprintf;
use function trim;
use function version_compare;

use const SORT_DESC;

final class Salmon2FilterForm extends Model
{
    public mixed $user = null;

    /**
     * @var string|null
     */
    public mixed $stage = null;
    /**
     * @var string|null
     */
    public mixed $special = null;
    /**
     * @var string|null
     */
    public mixed $result = null;
    /**
     * @var string|null
     */
    public mixed $reason = null;
    /**
     * @var string|null
     */
    public mixed $term = null;
    /**
     * @var string|null
     */
    public mixed $filter = null;

    /**
     * @var array{int, int}|null
     */
    private ?array $filterRotation = null;
    /**
     * @var array<string, SplatoonVersionGroup2>
     */
    private array $versions = [];

    #[Override]
    public function formName(): string
    {
        return 'filter';
    }

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->versions = $this->initVersions();
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stage', 'special', 'result', 'reason', 'term', 'filter'], 'string'],
            [['stage'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonMap2::class,
                'targetAttribute' => 'key',
            ],
            [['special'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonSpecial2::class,
                'targetAttribute' => 'key',
            ],
            [['result'], 'in',
                'range' => [
                    'cleared',
                    'failed',
                    'failed-wave3',
                    'failed-wave2',
                    'failed-wave1',
                ],
            ],
            [['reason'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonFailReason2::class,
                'targetAttribute' => 'key',
            ],
            [['term'], 'match',
                'pattern' => sprintf('/^(?:(?:%s))$/D', implode(')|(?:', [
                    '\d{4}-\d{2}', // YYYY-MM
                    ...array_map(
                        static fn (string $fixedPattern): string => preg_quote($fixedPattern, '/'),
                        ['this-rotation', 'prev-rotation', ...array_keys($this->getValidVersions())],
                    ),
                ])),
            ],
            [['filter'], 'validateFilter', 'skipOnEmpty' => true],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'stage' => Yii::t('app', 'Stage'),
            'special' => Yii::t('app', 'Special'),
            'result' => Yii::t('app-results', 'Result'),
            'reason' => Yii::t('app-salmon2', 'Fail Reason'),
            'term' => Yii::t('app', 'Period'),
            'filter' => Yii::t('app', 'Filter'),
        ];
    }

    public function validateFilter(string $attr, mixed $params): void
    {
        $value = trim(TypeHelper::stringOrEmpty(ArrayHelper::getValue($this, $attr)));
        if ($value === '' || $this->hasErrors($attr)) {
            return;
        }

        foreach (explode(' ', $value) as $v) {
            $v = trim($v);
            if ($v === '') {
                continue;
            }

            $rotation = self::parseRotationCondition($v);
            if ($rotation === null) {
                $this->addError($attr, Yii::t('yii', '{attribute} is invalid.', [
                    'attribute' => $this->getAttributeLabel($attr),
                ]));
                return;
            }
            $this->filterRotation = $rotation;
        }
    }

    /**
     * Returns whether a month can be selected as the term: from 2018-01 to the current month in UTC
     */
    public static function isSelectableMonth(DateTimeImmutable $monthStart, DateTimeImmutable $now): bool
    {
        return $monthStart >= new DateTimeImmutable('2018-01-01T00:00:00+00:00') &&
            $monthStart <= DateTimeHelper::utcMonthStart($now);
    }

    /**
     * Reads a "rotation:N" or "rotation:N-M" condition of the filter
     *
     * @return array{int, int}|null null when the condition is not valid
     */
    private static function parseRotationCondition(string $condition): ?array
    {
        if (preg_match('/^rotation:(\d+)$/', $condition, $match) === 1) {
            return [(int)$match[1], (int)$match[1]];
        }
        if (preg_match('/^rotation:(\d+)-(\d+)$/', $condition, $match) === 1) {
            return [(int)$match[1], (int)$match[2]];
        }
        return null;
    }

    /**
     * @return array{int, int}|null
     */
    public function getFilterRotation(): ?array
    {
        return $this->filterRotation;
    }

    public function decorateQuery(ActiveQuery $query): ActiveQuery
    {
        if (!$this->validate()) {
            $query->andWhere('0 = 1');
            return $query;
        }

        if (!TypeHelper::isBlank($this->stage)) {
            $stage = SalmonMap2::findOne(['key' => $this->stage]);
            $query->andWhere(['{{salmon2}}.[[stage_id]]' => $stage?->id]);
        }

        if (!TypeHelper::isBlank($this->special)) {
            $special = SalmonSpecial2::findOne(['key' => $this->special]);
            $query
                ->innerJoin(
                    'salmon_player2',
                    implode(' AND ', [
                        '{{salmon2}}.[[id]] = {{salmon_player2}}.[[work_id]]',
                        '{{salmon_player2}}.[[is_me]] = TRUE',
                    ]),
                )
                ->andWhere([
                    '{{salmon_player2}}.[[special_id]]' => $special?->id,
                ]);
        }

        if (!TypeHelper::isBlank($this->result)) {
            switch ($this->result) {
                case 'cleared':
                    $query->andWhere(['{{salmon2}}.[[clear_waves]]' => 3]);
                    break;

                case 'failed':
                    $query->andWhere(['<', '{{salmon2}}.[[clear_waves]]', 3]);
                    break;

                case 'failed-wave3':
                    $query->andWhere(['{{salmon2}}.[[clear_waves]]' => 2]);
                    break;

                case 'failed-wave2':
                    $query->andWhere(['{{salmon2}}.[[clear_waves]]' => 1]);
                    break;

                case 'failed-wave1':
                    $query->andWhere(['{{salmon2}}.[[clear_waves]]' => 0]);
                    break;
            }
        }

        if (!TypeHelper::isBlank($this->reason)) {
            $reason = SalmonFailReason2::findOne(['key' => $this->reason]);
            $query->andWhere(['{{salmon2}}.[[fail_reason_id]]' => $reason?->id]);
        }

        if (!TypeHelper::isBlank($this->term)) {
            [$versionPrefix, $vID] = PrefixedKey::split($this->term, PrefixedKey::VERSION);
            if ($this->term === 'this-rotation' || $this->term === 'prev-rotation') {
                if (($schedule = $this->getSchedule()) !== null) {
                    $query->andWhere(['{{salmon2}}.[[shift_period]]' => $schedule->period]);
                } else {
                    $query->andWhere('0 = 1');
                }
            } elseif ($versionPrefix === PrefixedKey::VERSION) {
                if (isset($this->versions[$vID])) {
                    [$date1, $date2] = $this->versions[$vID]->getAvailableDateRange();

                    $query->andWhere([
                        '>=',
                        '{{salmon2}}.[[shift_period]]',
                        BattleHelper::calcPeriod2($date1->getTimestamp()),
                    ]);

                    if ($date2 !== null) {
                        $query->andWhere([
                            '<',
                            '{{salmon2}}.[[shift_period]]',
                            BattleHelper::calcPeriod2($date2->getTimestamp()),
                        ]);
                    }
                } else {
                    $query->andWhere('0 = 1');
                }
            } elseif (($lowerLimit = YearMonth::monthStartFromString($this->term)) !== null) {
                if (self::isSelectableMonth($lowerLimit, DateTimeHelper::utcNow())) {
                    // 開始日時基準で検索する
                    $upperLimit = $lowerLimit->add(new DateInterval('P1M'));
                    $query->andWhere([
                        'BETWEEN',
                        '{{salmon2}}.[[shift_period]]',
                        BattleHelper::calcPeriod2($lowerLimit->getTimestamp()),
                        BattleHelper::calcPeriod2($upperLimit->getTimestamp() - 1),
                    ]);
                } else {
                    $query->andWhere('0 = 1');
                }
            } else {
                $query->andWhere('0 = 1');
            }
        }

        if (($this->filterRotation ?? []) !== []) {
            $query->andWhere(['BETWEEN', '{{salmon2}}.[[shift_period]]',
                $this->filterRotation[0],
                $this->filterRotation[1],
            ]);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPermalinkParams(): array
    {
        $results = [];

        if (!$this->validate()) {
            return $this->attributes;
        }

        // 特殊な属性以外をそのままコピー
        $filterAttributes = [
            'term',
        ];
        foreach ($this->attributes as $attr => $value) {
            if (in_array($attr, $filterAttributes, true)) {
                continue;
            }

            $value = trim(TypeHelper::stringOrNull($value) ?? '');
            if ($value !== '') {
                $results[$attr] = $value;
            }
        }

        if (!TypeHelper::isBlank($this->term)) {
            if ($this->term === 'this-rotation' || $this->term === 'prev-rotation') {
                if (($schedule = $this->getSchedule()) !== null) {
                    $results['filter'] = sprintf('rotation:%d', $schedule->period);
                }
            }
        }

        return $results;
    }

    private function getSchedule(): ?SalmonSchedule2
    {
        if ($this->term !== 'this-rotation' && $this->term !== 'prev-rotation') {
            return null;
        }

        return SalmonSchedule2::find()
            ->nowOrPast()
            ->newerFirst()
            ->offset($this->term === 'this-rotation' ? 0 : 1)
            ->limit(1)
            ->one();
    }

    /**
     * @return array<string, string>
     */
    public function getValidVersions(): array
    {
        $results = [];
        foreach ($this->versions as $v) {
            $results[PrefixedKey::join(PrefixedKey::VERSION, $v->tag ?? '')] = Yii::t('app', 'Version {0}', [
                Yii::t('app-version2', $v->name ?? ''),
            ]);
        }

        return $results;
    }

    /**
     * @return array<string, SplatoonVersionGroup2>
     */
    private function initVersions(): array
    {
        $versionGroupIds = [];
        $versions = SplatoonVersion2::find()
            ->andWhere(['and',
                ['<=', 'released_at', new Now()],
            ])
            ->all();
        foreach ($versions as $version) {
            if (version_compare('4.0.0', $version->tag, '<=')) {
                $versionGroupIds[] = $version->group_id;
            }
        }

        $groups = SplatoonVersionGroup2::find()
            ->andWhere(['id' => $versionGroupIds])
            ->orderBy(['tag' => SORT_DESC])
            ->all();

        // A group without the tag goes under '', as ArrayHelper::map() put it
        $results = [];
        foreach ($groups as $group) {
            $results[(string)$group->tag] = $group;
        }

        return $results;
    }
}
