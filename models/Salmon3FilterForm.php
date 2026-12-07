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
use app\enums\SalmonLobbyFilter3;
use app\enums\SalmonResultFilter3;
use app\models\salmon3FilterForm\DropdownListTrait;
use app\models\salmon3FilterForm\PermalinkTrait;
use app\models\salmon3FilterForm\QueryDecoratorTrait;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_column;
use function array_map;
use function array_merge;
use function filter_var;
use function hash_hmac;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;
use function str_starts_with;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;

final class Salmon3FilterForm extends Model
{
    use DropdownListTrait;
    use PermalinkTrait;
    use QueryDecoratorTrait;

    public string|null $lobby = null;
    public string|null $map = null;
    public string|null $result = null;
    public string|null $term = null;
    public string|null $term_from = null;
    public string|null $term_to = null;

    #[Override]
    public function formName(): string
    {
        return 'f';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['lobby', 'map', 'result', 'term', 'term_from', 'term_to'], 'string'],

            [['lobby'], 'in',
                'range' => array_column(SalmonLobbyFilter3::cases(), 'value'),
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
                'range' => array_column(SalmonResultFilter3::cases(), 'value'),
            ],
            [['term'], 'in',
                'range' => self::getKeyListFromDropdown($this->getTermDropdown()[0]),
            ],
            [['term_from', 'term_to'], 'filter', 'filter' => DateTimeLocal::toFormValue(...)],
            [['term_from', 'term_to'], 'required',
                'when' => static fn (self $model): bool => $model->term === 'term',
            ],
            [['term_from', 'term_to'], 'datetime',
                'format' => 'php:Y-m-d H:i:s',
                'when' => static fn (self $model, string $attribute): bool => !str_starts_with(TypeHelper::stringOrEmpty(ArrayHelper::getValue($model, $attribute)), '@'),
            ],
            [['term_from', 'term_to'], 'match',
                'pattern' => '/^@\d+$/',
                'when' => static fn (self $model, string $attribute): bool => str_starts_with(TypeHelper::stringOrEmpty(ArrayHelper::getValue($model, $attribute)), '@'),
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
            preg_match('/^@(\d+)$/', $value, $match) !== 1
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
    private static function getKeyListFromDropdown(array $options): array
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
