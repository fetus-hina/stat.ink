<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeZone;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Translator;
use app\models\Map2;
use app\models\openapi\DateTime;
use app\models\openapi\Name;
use app\models\openapi\ShortName;
use app\models\openapi\SplatNet2ID;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;

/**
 * Represents Map2 in the API responses and the API document
 */
#[InjectTo([Map2::class])]
trait Map2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'splatnet' => $this->splatnet,
            'name' => Translator::translateToAll('app-map2', $this->name),
            'short_name' => Translator::translateToAll('app-map2', $this->short_name),
            'area' => $this->area,
            'release_at' => DateTimeFormatter::dateTimeToJsonTime(
                DateTimeHelper::parse($this->release_at),
                new DateTimeZone('Etc/UTC'),
            ),
        ];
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
                'splatnet' => static::oapiRef(SplatNet2ID::class),
                'name' => static::oapiRef(Name::class),
                'short_name' => static::oapiRef(ShortName::class),
                'area' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Total area'),
                ],
                'release_at' => array_merge(DateTime::openApiSchema(), [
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
            Name::class,
            ShortName::class,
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
