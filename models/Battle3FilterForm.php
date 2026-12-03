<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Throwable;
use Yii;
use app\components\helpers\DateTimeLocal;
use app\components\helpers\TypeHelper;
use app\models\battle3FilterForm\DropdownListTrait;
use app\models\battle3FilterForm\PermalinkTrait;
use app\models\battle3FilterForm\QueryDecoratorTrait;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_merge;
use function filter_var;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;
use function substr;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;

final class Battle3FilterForm extends Model
{
    use DropdownListTrait;
    use PermalinkTrait;
    use QueryDecoratorTrait;

    public const string PREFIX_WEAPON_MAIN = '~';
    public const string PREFIX_WEAPON_SPECIAL = '*';
    public const string PREFIX_WEAPON_SUB = '+';
    public const string PREFIX_WEAPON_TYPE = '@';
    public const string PREFIX_TERM_SEASON = '@';

    public const string RESULT_NOT_DRAW = '~not_draw';
    public const string RESULT_NOT_WIN = '~not_win';
    public const string RESULT_UNKNOWN = '~unknown';
    public const string RESULT_VIRTUAL_LOSE = '~lose';
    public const string RESULT_WIN_OR_LOSE = '~win_lose';

    public const string LOBBY_NOT_PRIVATE = '!private';

    public const string PLAYED_WITH_SIDE_GOOD_GUYS = 'good_guys';
    public const string PLAYED_WITH_SIDE_BAD_GUYS = 'bad_guys';

    public ?string $lobby = null;
    public ?string $rule = null;
    public ?string $map = null;
    public ?string $weapon = null;
    public ?string $result = null;
    public ?string $knockout = null;
    public ?string $term = null;
    public ?string $term_from = null;
    public ?string $term_to = null;
    public ?string $played_with = null;
    public ?string $played_with_side = null;

    /**
     * @inheritdoc
     */
    #[Override]
    public function formName()
    {
        return 'f';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['lobby', 'rule', 'map', 'weapon', 'result', 'knockout', 'term'], 'string'],
            [['term_from', 'term_to', 'played_with', 'played_with_side'], 'string'],

            [['lobby'], 'in',
                'range' => array_merge(
                    self::getKeyList(Lobby3::class),
                    self::getKeyList(LobbyGroup3::class, '@'),
                    [self::LOBBY_NOT_PRIVATE],
                ),
            ],
            [['rule'], 'in',
                'range' => array_merge(
                    self::getKeyList(Rule3::class),
                    self::getKeyList(RuleGroup3::class, '@'),
                ),
            ],
            [['map'], 'exist',
                'targetClass' => Map3::class,
                'targetAttribute' => 'key',
            ],
            [['weapon'], 'in',
                'range' => array_merge(
                    self::getKeyList(Weapon3::class),
                    self::getKeyList(WeaponType3::class, self::PREFIX_WEAPON_TYPE),
                    self::getKeyList(Subweapon3::class, self::PREFIX_WEAPON_SUB),
                    self::getKeyList(Special3::class, self::PREFIX_WEAPON_SPECIAL),
                    self::getKeyList(Mainweapon3::class, self::PREFIX_WEAPON_MAIN),
                ),
            ],
            [['result'], 'in',
                'range' => array_merge(self::getKeyList(Result3::class), [
                    self::RESULT_NOT_DRAW,
                    self::RESULT_NOT_WIN,
                    self::RESULT_UNKNOWN,
                    self::RESULT_VIRTUAL_LOSE,
                    self::RESULT_WIN_OR_LOSE,
                ]),
            ],
            [['knockout'], 'in',
                'range' => ['yes', 'no'],
            ],
            [['term'], 'in',
                'range' => self::getKeyListFromDropdown(...$this->getTermDropdown()),
            ],

            [['term_from', 'term_to'], 'filter', 'filter' => DateTimeLocal::toFormValue(...)],
            [['term_from', 'term_to'], 'required',
                'when' => static fn (self $model): bool => $model->term === 'term',
            ],
            [['term_from', 'term_to'], 'datetime',
                'format' => 'php:Y-m-d H:i:s',
                'when' => static fn (self $model, string $attribute): bool => substr(TypeHelper::stringOrEmpty($model->$attribute), 0, 1) !== '@',
            ],
            [['term_from', 'term_to'], 'match',
                'pattern' => '/^@\d+$/',
                'when' => static fn (self $model, string $attribute): bool => substr(TypeHelper::stringOrEmpty($model->$attribute), 0, 1) === '@',
            ],
            [['played_with'], 'match',
                'pattern' => '/^[0-9a-f]{32}$/',
            ],
            [['played_with_side'], 'in',
                'range' => [
                    self::PLAYED_WITH_SIDE_GOOD_GUYS,
                    self::PLAYED_WITH_SIDE_BAD_GUYS,
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'knockout' => Yii::t('app-results', 'Knockout'),
            'lobby' => Yii::t('app', 'Lobby'),
            'map' => Yii::t('app', 'Stage'),
            'played_with' => Yii::t('app-filter', 'Played With'),
            'played_with_side' => Yii::t('app-filter', 'Played With (Side)'),
            'result' => Yii::t('app-results', 'Result'),
            'rule' => Yii::t('app', 'Mode'),
            'term' => Yii::t('app', 'Term'),
            'term_from' => Yii::t('app-filter', 'Period From'),
            'term_to' => Yii::t('app-filter', 'Period To'),
            'weapon' => Yii::t('app', 'Weapon'),
        ];
    }

    public function updateUnixtimeToString(): void
    {
        if ($this->term === 'term') {
            $this->term_from = self::unixtimeToString($this->term_from);
            $this->term_to = self::unixtimeToString($this->term_to);
        }
    }

    private static function unixtimeToString(?string $value): ?string
    {
        if (
            !is_string($value) ||
            !preg_match('/^@(\d+)$/', $value, $match)
        ) {
            return $value;
        }

        $timestamp = filter_var($match[1], FILTER_VALIDATE_INT);
        if (!is_int($timestamp)) {
            return $value;
        }

        try {
            return new DateTimeImmutable('now', new DateTimeZone(Yii::$app->timeZone))
                ->setTimestamp($timestamp)
                ->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
        }
        return $value;
    }

    /**
     * @param class-string<ActiveRecord> $modelClass
     * @return string[]
     */
    private static function getKeyList(string $modelClass, ?string $prefix = null): array
    {
        return ArrayHelper::getColumn(
            $modelClass::find()->orderBy(['key' => SORT_ASC])->all(),
            static fn (ActiveRecord $model): string => $prefix . TypeHelper::string($model->getAttribute('key')),
        );
    }

    /**
     * @param array<mixed> $options
     * @return string[]
     */
    private static function getKeyListFromDropdown(array $options, mixed $optionsUnused = null): array
    {
        $results = [];
        foreach ($options as $key => $value) {
            if (is_array($value)) {
                // optgroup
                $results = array_merge($results, self::getKeyListFromDropdown($value));
            } else {
                $results[] = $key;
            }
        }
        return $results;
    }
}
