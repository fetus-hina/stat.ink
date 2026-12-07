<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeZone;
use Override;
use Yii;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\Translator;
use app\models\query\Map2Query;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;
use function call_user_func;
use function count;
use function is_callable;
use function sprintf;
use function str_starts_with;
use function strcmp;
use function strnatcasecmp;
use function strtotime;
use function substr;

/**
 * This is the model class for table "map2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 * @property int|null $area
 * @property string|null $release_at
 * @property int|null $splatnet
 */
final class Map2 extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function find(): Map2Query
    {
        return new Map2Query(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'map2';
    }

    /**
     * @return array<string, string>
     */
    public static function getSortedMap(mixed $callback = null): array
    {
        Yii::beginProfile(__METHOD__, self::class);
        try {
            $query = self::find();
            if ($callback && is_callable($callback)) {
                call_user_func($callback, $query);
            }

            return Yii::$app->cache->getOrSet(
                [
                    __METHOD__,
                    Yii::$app->language,
                    $query->createCommand()->rawSql,
                ],
                static fn (): array => ArrayHelper::map(
                    self::sort($query->all()),
                    'key',
                    static fn (self $row): string => Yii::t('app-map2', $row->name),
                ),
                86400,
            );
        } finally {
            Yii::endProfile(__METHOD__, self::class);
        }
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'short_name'], 'required'],
            [['area', 'splatnet'], 'integer'],
            [['release_at'], 'safe'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['short_name'], 'unique'],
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
            'key' => 'Key',
            'name' => 'Name',
            'short_name' => 'Short Name',
            'area' => 'Area',
            'release_at' => 'Release At',
            'splatnet' => 'SplatNet ID',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        $t = $this->release_at !== null ? strtotime($this->release_at) : null;
        return [
            'key' => $this->key,
            'splatnet' => $this->splatnet,
            'name' => Translator::translateToAll('app-map2', $this->name),
            'short_name' => Translator::translateToAll('app-map2', $this->short_name),
            'area' => $this->area,
            'release_at' => $t !== null && $t !== false
                ? DateTimeFormatter::unixTimeToJsonArray(
                    $t,
                    new DateTimeZone('Etc/UTC'),
                )
                : null,
        ];
    }

    /**
     * @param self[] $list
     * @return self[]
     */
    public static function sort(array $list): array
    {
        $profile = sprintf('Sort %d elements', count($list));
        Yii::beginProfile($profile, __METHOD__);
        try {
            return ArrayHelper::sort(
                $list,
                static fn (self $a, self $b): int => self::compare($a, $b),
            );
        } finally {
            Yii::endProfile($profile, __METHOD__);
        }
    }

    public static function compare(self $a, self $b): int
    {
        return self::getCompareClass($a) <=> self::getCompareClass($b)
            ?: strnatcasecmp(Yii::t('app-map2', $a->name), Yii::t('app-map2', $b->name))
            ?: strnatcasecmp($a->name, $b->name)
            ?: strcmp($a->key, $b->key);
    }

    private static function getCompareClass(self $self): int
    {
        if (str_starts_with($self->key, 'mystery')) {
            if ($self->key === 'mystery') {
                return 1;
            }

            return 1 + (int)substr($self->key, 8);
        }

        return 0;
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::sort(static::find()->all());
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Stage information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Stage'),
                        'app-map2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'splatnet' => static::oapiRef(openapi\SplatNet2ID::class),
                'name' => static::oapiRef(openapi\Name::class),
                'short_name' => static::oapiRef(openapi\ShortName::class),
                'area' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Total area'),
                ],
                'release_at' => array_merge(openapi\DateTime::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Date and time when ready to play'),
                    'nullable' => true,
                ]),
            ],
            'example' => $values[0]->toJsonArray(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            openapi\Name::class,
            openapi\ShortName::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::sort(
                static::find()
                    ->andWhere([
                        'key' => [
                            'battera',
                            'kombu',
                        ],
                    ])
                    ->all(),
            ),
        ));
    }
}
