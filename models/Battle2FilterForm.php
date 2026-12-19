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
use Yii;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\DateTimeLocal;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_filter;
use function array_map;
use function array_merge;
use function explode;
use function implode;
use function in_array;
use function is_array;
use function is_scalar;
use function preg_match;
use function sprintf;
use function str_starts_with;
use function strpos;
use function substr;
use function trim;
use function vsprintf;

final class Battle2FilterForm extends Model
{
    /**
     * @var string|null
     */
    public mixed $screen_name = null;

    /**
     * @var string|null
     */
    public mixed $rule = null;
    /**
     * @var string|null
     */
    public mixed $map = null;
    /**
     * @var string|null
     */
    public mixed $weapon = null;
    /**
     * @var string|null
     */
    public mixed $rank = null;
    /**
     * @var string|bool|null
     */
    public mixed $result = null;
    /**
     * @var string|bool|null
     */
    public mixed $has_disconnect = null;
    /**
     * @var string|null
     */
    public mixed $term = null;
    /**
     * @var string|null
     */
    public mixed $term_from = null;
    /**
     * @var string|null
     */
    public mixed $term_to = null;
    /**
     * @var string|null
     */
    public mixed $timezone = null;
    /**
     * @var string|null old, for compatibility. Use filterIdRange.
     */
    public mixed $id_from = null;
    /**
     * @var string|null old, for compatibility. Use filterIdRange.
     */
    public mixed $id_to = null;
    /**
     * @var string|null
     */
    public mixed $filter = null;
    /**
     * @var string|null "good" or "bad", refs $filterWithPrincipalId
     */
    public mixed $with_team = null;

    private ?string $filterTeam = null;
    /**
     * @var array{int, int}|null [ from, to ]
     */
    private ?array $filterIdRange = null;
    /**
     * @var array{int, int}|null [ from, to ]
     */
    private ?array $filterPeriod = null;
    private ?string $filterWithPrincipalId = null;

    #[Override]
    public function formName(): string
    {
        return 'filter';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'screen_name',
            ],
            [['rule'], 'in',
                'range' => [
                    'standard-regular-nawabari',
                    'standard-gachi-any',
                    'standard-gachi-area',
                    'standard-gachi-yagura',
                    'standard-gachi-hoko',
                    'standard-gachi-asari',
                    'any-gachi-any',
                    'any-gachi-area',
                    'any-gachi-yagura',
                    'any-gachi-hoko',
                    'any-gachi-asari',
                    'any_squad-gachi-any',
                    'any_squad-gachi-area',
                    'any_squad-gachi-yagura',
                    'any_squad-gachi-hoko',
                    'any_squad-gachi-asari',
                    'squad_2-gachi-any',
                    'squad_2-gachi-area',
                    'squad_2-gachi-yagura',
                    'squad_2-gachi-hoko',
                    'squad_2-gachi-asari',
                    'squad_4-gachi-any',
                    'squad_4-gachi-area',
                    'squad_4-gachi-yagura',
                    'squad_4-gachi-hoko',
                    'squad_4-gachi-asari',
                    'any-fest-nawabari',
                    'fest_normal-fest-nawabari',
                    'standard-fest-nawabari',
                    'squad_4-fest-nawabari',
                    'private-private-any',
                    'private-private-nawabari',
                    'private-private-gachi',
                    'private-private-area',
                    'private-private-yagura',
                    'private-private-hoko',
                    'private-private-asari',
                ],
            ],
            [['map'], 'exist',
                'targetClass' => Map2::class,
                'targetAttribute' => 'key',
            ],
            [['weapon'], 'exist',
                'targetClass' => Weapon2::class,
                'targetAttribute' => 'key',
                'when' => fn (): bool => PrefixedKey::split(TypeHelper::stringOrEmpty($this->weapon), ...PrefixedKey::WEAPON_PREFIXES)[0] === '',
            ],
            [['weapon'], 'validateWeapon',
                'params' => [
                    'modelClass' => WeaponType2::class,
                ],
                'when' => fn (): bool => str_starts_with(TypeHelper::stringOrEmpty($this->weapon), PrefixedKey::WEAPON_TYPE),
            ],
            [['weapon'], 'validateWeapon',
                'params' => [
                    'modelClass' => Subweapon2::class,
                ],
                'when' => fn (): bool => str_starts_with(TypeHelper::stringOrEmpty($this->weapon), PrefixedKey::SUB_WEAPON),
            ],
            [['weapon'], 'validateWeapon',
                'params' => [
                    'modelClass' => Special2::class,
                ],
                'when' => fn (): bool => str_starts_with(TypeHelper::stringOrEmpty($this->weapon), PrefixedKey::SPECIAL_WEAPON),
            ],
            [['weapon'], 'validateRepresentativeWeapon',
                'when' => fn (): bool => str_starts_with(TypeHelper::stringOrEmpty($this->weapon), PrefixedKey::MAIN_WEAPON),
            ],
            [['rank'], 'exist',
                'targetClass' => Rank2::class,
                'targetAttribute' => 'key',
                'when' => fn (): bool => !str_starts_with(TypeHelper::stringOrEmpty($this->rank), PrefixedKey::RANK_GROUP),
            ],
            [['rank'], 'validateRankGroup',
                'when' => fn (): bool => str_starts_with(TypeHelper::stringOrEmpty($this->rank), PrefixedKey::RANK_GROUP),
            ],
            [['result'], 'boolean',
                'trueValue' => 'win',
                'falseValue' => 'lose',
            ],
            [['has_disconnect'], 'boolean',
                'trueValue' => 'yes',
                'falseValue' => 'no',
            ],
            [['term'], 'in',
                'range' => array_merge(
                    [
                        'this-period',
                        'last-period',
                        'last-2-periods',
                        'last-3-periods',
                        'last-4-periods',
                        '24h',
                        'today',
                        'yesterday',
                        'this-month-utc',
                        'last-month-utc',
                        'last-10-battles',
                        'last-20-battles',
                        'last-50-battles',
                        'last-100-battles',
                        'last-200-battles',
                        'this-fest',
                        'term',
                    ],
                    array_map(
                        static fn (SplatoonVersionGroup2 $a): string => PrefixedKey::join(PrefixedKey::VERSION_GROUP, $a->tag ?? ''),
                        SplatoonVersionGroup2::find()->all(),
                    ),
                    array_map(
                        static fn (SplatoonVersion2 $a): string => PrefixedKey::join(PrefixedKey::VERSION, $a->tag),
                        SplatoonVersion2::find()->all(),
                    ),
                ),
            ],
            [['term_from', 'term_to'], 'filter', 'filter' => DateTimeLocal::toFormValue(...)],
            [['term_from', 'term_to'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
            [['timezone'], 'validateTimezone', 'skipOnEmpty' => false],
            [['id_from', 'id_to'], 'integer', 'min' => 1],
            [['filter'], 'validateFilter', 'skipOnEmpty' => true],
            [['with_team'], 'string'],
            [['with_team'], 'in', 'range' => ['good', 'bad']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'screen_name' => Yii::t('app', 'Screen Name'),
            'rule' => Yii::t('app', 'Mode'),
            'map' => Yii::t('app', 'Stage'),
            'weapon' => Yii::t('app', 'Weapon'),
            'rank' => Yii::t('app', 'Rank'),
            'result' => Yii::t('app-results', 'Result'),
            'has_disconnect' => Yii::t('app-filter', 'Connectivity'),
            'term' => Yii::t('app', 'Term'),
            'term_from' => Yii::t('app-filter', 'Period From'),
            'term_to' => Yii::t('app-filter', 'Period To'),
            'id_from' => Yii::t('app-filter', 'ID From'),
            'id_to' => Yii::t('app-filter', 'ID To'),
            'filter' => Yii::t('app', 'Filter'),
            'with_team' => Yii::t('app-filter', 'Target Player\'s Team'),
        ];
    }

    /**
     * @param array<mixed> $data
     */
    #[Override]
    public function load($data, $formName = null): bool
    {
        foreach (['id_from', 'id_to'] as $key) {
            if (isset($data[$key])) {
                $value = $data[$key];
                if (is_scalar($value) && trim((string)$value) !== '') {
                    $this->$key = trim((string)$value);
                }
            }
        }
        return parent::load($data, $formName);
    }

    /**
     * Drops the values from the request that are not scalars, such as filter[rule][]=x: the filter
     * reads every attribute as a string, so an array would fail it, even after a failed validation
     *
     * @param mixed $values
     */
    #[Override]
    public function setAttributes($values, $safeOnly = true): void
    {
        // load() passes filter=x as it is; the parent ignores a value that is not an array
        if (!is_array($values)) {
            return;
        }

        parent::setAttributes(
            TypeHelper::stringKeyed(
                array_filter(
                    $values,
                    static fn (mixed $value): bool => $value === null || is_scalar($value),
                ),
            ),
            $safeOnly,
        );
    }

    /**
     * @param array{modelClass: class-string<ActiveRecord>} $params
     */
    public function validateWeapon(string $attr, mixed $params): void
    {
        $value = substr(TypeHelper::stringOrEmpty(ArrayHelper::getValue($this, $attr)), 1);
        $isExist = $params['modelClass']::findOne(['key' => $value]) !== null;
        if (!$isExist) {
            $this->addError(
                $attr,
                Yii::t('yii', '{attribute} is invalid.', [
                    'attribute' => $this->getAttributeLabel($attr),
                ]),
            );
        }
    }

    public function validateRepresentativeWeapon(string $attr, mixed $params): void
    {
        $value = substr(TypeHelper::stringOrEmpty(ArrayHelper::getValue($this, $attr)), 1);
        $count = Weapon2::find()
            ->andWhere('{{weapon2}}.[[id]] = {{weapon2}}.[[main_group_id]]')
            ->andWhere(['key' => $value])
            ->count();
        if ($count < 1) {
            $this->addError(
                $attr,
                Yii::t('yii', '{attribute} is invalid.', [
                    'attribute' => $this->getAttributeLabel($attr),
                ]),
            );
        }
    }

    public function validateRankGroup(string $attr, mixed $params): void
    {
        $value = substr(TypeHelper::stringOrEmpty(ArrayHelper::getValue($this, $attr)), 1);
        $count = RankGroup2::find()
            ->andWhere(['key' => $value])
            ->count();
        if ($count < 1) {
            $this->addError(
                $attr,
                Yii::t('yii', '{attribute} is invalid.', [
                    'attribute' => $this->getAttributeLabel($attr),
                ]),
            );
        }
    }

    public function validateTimezone(string $attr, mixed $params): void
    {
        $value = ArrayHelper::getValue($this, $attr);
        if (is_scalar($value) && !TypeHelper::isBlank($value)) {
            $exist = Timezone::find()->where(['identifier' => $value])->exists();
            if ($exist) {
                return;
            }
        }
        Yii::configure($this, [$attr => Yii::$app->timeZone]);
    }

    public function validateFilter(string $attr, mixed $params): void
    {
        $value = trim(TypeHelper::stringOrEmpty(ArrayHelper::getValue($this, $attr)));
        if ($value === '' || $this->hasErrors($attr)) {
            return;
        }

        foreach (explode(' ', $value) as $v) {
            $v = trim($v);
            if ($v !== '' && !$this->applyFilterCondition($v)) {
                $this->addError($attr, Yii::t('yii', '{attribute} is invalid.', [
                    'attribute' => $this->getAttributeLabel($attr),
                ]));
                return;
            }
        }
    }

    /**
     * Applies one "key:value" condition of the filter
     *
     * Returns false when the condition is not valid.
     */
    private function applyFilterCondition(string $condition): bool
    {
        $pos = strpos($condition, ':');
        if ($pos === false || $pos < 1) {
            return false;
        }

        $value = substr($condition, $pos + 1);
        switch (substr($condition, 0, $pos)) {
            case 'team':
                if (!$this->isValidTeamFilter($value)) {
                    return false;
                }
                $this->filterTeam = $value;
                return true;

            case 'id':
                if (preg_match('/^(\d+)-(\d+)$/', $value, $match) !== 1) {
                    return false;
                }
                $this->filterIdRange = [
                    (int)$match[1],
                    (int)$match[2],
                ];
                return true;

            case 'period':
                if (preg_match('/^\d+$/', $value) === 1) {
                    $this->filterPeriod = [(int)$value, (int)$value];
                    return true;
                }
                if (preg_match('/^(\d+)-(\d+)$/', $value, $match) === 1) {
                    $this->filterPeriod = [
                        (int)$match[1],
                        (int)$match[2],
                    ];
                    return true;
                }
                return false;

            case 'with':
                if (preg_match('/^[0-9a-f]{16}$/', $value) !== 1) {
                    return false;
                }
                $this->filterWithPrincipalId = $value;
                return true;

            default:
                return false;
        }
    }

    protected function isValidTeamFilter(string $value): bool
    {
        return preg_match('/^[0-9a-zA-Z]+$/', $value) === 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPermLink(string|false $formName = false): array
    {
        if ($formName === false) {
            $formName = $this->formName();
        }

        $ret = [];
        $push = static function (string $key, mixed $value) use ($formName, &$ret): void {
            if ($formName !== '') {
                $key = sprintf('%s[%s]', $formName, $key);
            }
            $ret[$key] = $value;
        };

        $pushFilter = static function (string $key, int|string $value) use ($formName, &$ret): void {
            $formKey = 'filter';
            if ($formName !== '') {
                $formKey = sprintf('%s[filter]', $formName);
            }

            $values = ArrayHelper::withoutBlanks(
                explode(' ', TypeHelper::stringOrEmpty($ret[$formKey] ?? null)),
            );
            $values = array_filter(
                $values,
                static fn (string $_): bool => !str_starts_with($_, $key . ':'),
            );
            $values[] = $key . ':' . $value;
            $ret[$formKey] = implode(' ', $values);
        };

        $copyKeys = [
            'rule',
            'map',
            'weapon',
            'rank',
            'result',
            'has_disconnect',
            'id_from',
            'id_to',
            'filter',
        ];
        foreach ($copyKeys as $key) {
            $value = $this->$key;
            if ((string)$value !== '') {
                $push($key, $value);
            }
        }

        if (
            preg_match('/^[0-9a-f]{16}$/', (string)$this->filterWithPrincipalId) === 1 &&
            in_array((string)$this->with_team, ['good', 'bad'], true)
        ) {
            $push('with_team', $this->with_team);
        }

        $now = DateTimeHelper::now();
        $tz = Yii::$app->timeZone;
        // The query reads the terms in the filter's time zone; the permalink writes them in the application's
        $filterTz = Timezone::findDateTimeZone($this->timezone);
        $filterNow = $now->setTimezone($filterTz);
        $format = static fn (DateTimeImmutable $time): string => $time
            ->setTimezone(new DateTimeZone($tz))
            ->format('Y-m-d H:i:s');
        switch ($this->term) {
            case 'this-period':
                $pushFilter('period', (string)BattleHelper::calcPeriod2($now->getTimestamp()));
                break;

            case 'last-period':
                $pushFilter('period', (string)BattleHelper::calcPeriod2($now->getTimestamp()) - 1);
                break;

            case '24h':
            case 'today':
                // Up to now
                [$from] = DateTimeHelper::termRange($this->term === '24h' ? '24h' : 'today', $filterNow);
                $push('term', 'term');
                $push('term_from', $format($from));
                $push('term_to', $format($now));
                $push('timezone', $tz);
                break;

            case 'yesterday':
                // The term filter includes term_to, so the day ends one second before the next day
                [$from, $to] = DateTimeHelper::termRange('yesterday', $filterNow);
                $push('term', 'term');
                $push('term_from', $format($from));
                $push('term_to', $format($to->sub(new DateInterval('PT1S'))));
                $push('timezone', $tz);
                break;

            case 'this-month-utc':
                $pushFilter('period', vsprintf('%d-%d', [
                    BattleHelper::calcPeriod2(DateTimeHelper::utcMonthStart($now)->getTimestamp()),
                    BattleHelper::calcPeriod2($now->getTimestamp()),
                ]));
                break;

            case 'last-month-utc':
                $pushFilter('period', vsprintf('%d-%d', [
                    BattleHelper::calcPeriod2(DateTimeHelper::utcMonthStart($now, -1)->getTimestamp()),
                    BattleHelper::calcPeriod2(DateTimeHelper::utcMonthStart($now)->getTimestamp()) - 1,
                ]));
                break;

            case 'this-fest':
                $range = $this->getLastSplatfestPeriodRange();
                if ($range !== null) {
                    $pushFilter('period', vsprintf('%d-%d', $range));
                } else {
                    $pushFilter('period', '0');
                }
                break;

            case 'term':
                $from = DateTimeHelper::parse(TypeHelper::stringOrNull($this->term_from), $filterTz)
                    ?? new DateTimeImmutable('@0'); // 1970-01-01 00:00:00 UTC
                $to = DateTimeHelper::parse(TypeHelper::stringOrNull($this->term_to), $filterTz) ?? $now;
                $push('term', 'term');
                $push('term_from', $format($from));
                $push('term_to', $format($to));
                $push('timezone', $tz);
                break;

            default:
                if (preg_match('/^last-(\d+)-battles/', $this->term ?? '', $match) === 1) {
                    $range = BattleHelper::getNBattlesRange2($this, (int)$match[1]);
                    if ($range === null || !$range->hasValidIds()) {
                        break;
                    }
                    $pushFilter(
                        'id',
                        sprintf('%d-%d', $range->minId, $range->maxId),
                    );
                } elseif (preg_match('/^last-(\d+)-periods/', $this->term ?? '', $match) === 1) {
                    $currentPeriod = BattleHelper::calcPeriod2($now->getTimestamp());
                    $pushFilter(
                        'period',
                        sprintf('%d-%d', $currentPeriod - (int)$match[1] + 1, $currentPeriod),
                    );
                } elseif (preg_match('/^~?v\d+/', $this->term ?? '') === 1) {
                    $push('term', $this->term);
                }
                break;
        }

        return $ret;
    }

    /**
     * @return array<string, mixed>
     */
    public function toQueryParams(string|false $formName = false): array
    {
        if ($formName === false) {
            $formName = $this->formName();
        }

        $ret = [];
        $push = static function (string $key, mixed $value) use ($formName, &$ret): void {
            if ($formName !== '' && $key !== 'screen_name') {
                $key = sprintf('%s[%s]', $formName, $key);
            }
            $ret[$key] = $value;
        };

        $termSubParams = ['term_from', 'term_to', 'timezone'];
        foreach ($this->attributes as $key => $value) {
            if (in_array($key, $termSubParams, true)) {
                continue;
            }
            if ((TypeHelper::stringOrNull($value) ?? '') !== '') {
                $push($key, $value);
                if ($key === 'term') {
                    foreach ($termSubParams as $key2) {
                        $value2 = TypeHelper::stringOrNull($this->attributes[$key2]) ?? '';
                        if ($value2 !== '') {
                            $push($key2, $value2);
                        }
                    }
                }
            }
        }

        return $ret;
    }

    /**
     * Returns the periods of the last splatfest the user of the form played
     *
     * @return array{int, int}|null
     */
    public function getLastSplatfestPeriodRange(): ?array
    {
        $user = User::findOne(['screen_name' => $this->screen_name]);
        return $user === null
            ? null
            : BattleHelper::getLastPlayedSplatfestPeriodRange2($user);
    }

    public function getFilterTeam(): ?string
    {
        return $this->filterTeam;
    }

    /**
     * @return array{int, int}|null
     */
    public function getFilterIdRange(): ?array
    {
        return $this->filterIdRange;
    }

    /**
     * @return array{int, int}|null
     */
    public function getFilterPeriod(): ?array
    {
        return $this->filterPeriod;
    }

    public function getFilterWithPrincipalId(): ?string
    {
        return $this->filterWithPrincipalId;
    }
}
