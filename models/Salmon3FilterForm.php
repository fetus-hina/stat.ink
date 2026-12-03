<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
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
use app\models\salmon3FilterForm\DropdownListTrait;
use app\models\salmon3FilterForm\PermalinkTrait;
use app\models\salmon3FilterForm\QueryDecoratorTrait;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function filter_var;
use function hash_hmac;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;
use function substr;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;

final class Salmon3FilterForm extends Model
{
    use DropdownListTrait;
    use PermalinkTrait;
    use QueryDecoratorTrait;

    public const string LOBBY_ALL = '';
    public const string LOBBY_BIG_RUN = 'bigrun';
    public const string LOBBY_EGGSTRA_WORK = 'eggstra';
    public const string LOBBY_NORMAL = 'normal';
    public const string LOBBY_NOT_PRIVATE = '!private';
    public const string LOBBY_PRIVATE = 'private';

    public const string RESULT_CLEARED = 'cleared';
    public const string RESULT_CLEARED_KING_APPEAR = 'cleared-king-appear';
    public const string RESULT_CLEARED_KING_DEFEAT = 'cleared-king-defeat';
    public const string RESULT_CLEARED_KING_FAILED = 'cleared-king-failed';
    public const string RESULT_FAILED = 'failed';
    public const string RESULT_FAILED_W1 = 'failed-w1';
    public const string RESULT_FAILED_W2 = 'failed-w2';
    public const string RESULT_FAILED_W3 = 'failed-w3';
    public const string RESULT_FAILED_W4 = 'failed-w4';
    public const string RESULT_FAILED_W5 = 'failed-w5';

    public string|null $lobby = null;
    public string|null $map = null;
    public string|null $result = null;
    public string|null $term = null;
    public string|null $term_from = null;
    public string|null $term_to = null;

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
            [['lobby', 'map', 'result', 'term', 'term_from', 'term_to'], 'string'],

            [['lobby'], 'in',
                'range' => [
                    // self::LOBBY_ALL,
                    self::LOBBY_BIG_RUN,
                    self::LOBBY_EGGSTRA_WORK,
                    self::LOBBY_NORMAL,
                    self::LOBBY_NOT_PRIVATE,
                    self::LOBBY_PRIVATE,
                ],
            ],
            [['map'], 'in',
                'range' => Yii::$app->cache->getOrSet(
                    hash_hmac('sha256', 'map', __FILE__),
                    static fn (): array => array_merge(
                        self::getKeyList(SalmonMap3::class),
                        self::getBigRunKeys(),
                    ),
                    7200,
                ),
            ],
            [['result'], 'in',
                'range' => [
                    self::RESULT_CLEARED,
                    self::RESULT_CLEARED_KING_APPEAR,
                    self::RESULT_CLEARED_KING_DEFEAT,
                    self::RESULT_CLEARED_KING_FAILED,
                    self::RESULT_FAILED,
                    self::RESULT_FAILED_W1,
                    self::RESULT_FAILED_W2,
                    self::RESULT_FAILED_W3,
                    self::RESULT_FAILED_W4,
                    self::RESULT_FAILED_W5,
                ],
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
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'lobby' => Yii::t('app', 'Lobby'),
            'map' => Yii::t('app', 'Stage'),
            'result' => Yii::t('app-results', 'Result'),
            'term' => Yii::t('app', 'Term'),
            'term_from' => Yii::t('app-filter', 'Period From'),
            'term_to' => Yii::t('app-filter', 'Period To'),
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
    private static function getKeyList(string $modelClass): array
    {
        return Yii::$app->cache->getOrSet(
            hash_hmac('sha256', $modelClass, __METHOD__),
            static fn (): array => array_map(
                static fn (ActiveRecord $model): string => TypeHelper::string($model->getAttribute('key')),
                $modelClass::find()->orderBy(['key' => SORT_ASC])->all(),
            ),
            600,
        );
    }

    /**
     * @param array<int|string, mixed> $options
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
                $results[] = (string)$key;
            }
        }

        return $results;
    }

    /**
     * @return string[]
     */
    private static function getBigRunKeys(): array
    {
        return ArrayHelper::getColumn(
            BigrunMap3::find()
                ->orderBy(['key' => SORT_ASC])
                ->all(),
            'key',
        );
    }
}
